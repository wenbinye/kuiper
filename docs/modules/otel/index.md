# 可观测性模块（OpenTelemetry）

## 概述

Kuiper 的可观测性模块基于 [OpenTelemetry PHP SDK](https://opentelemetry.io/docs/languages/php/)，
为应用提供**分布式追踪（trace）**与**指标（metrics）**采集能力，通过 OTLP/HTTP(protobuf)
把数据推送到 OpenTelemetry Collector。

- **只做 metrics + trace**：日志继续走框架现有的 [日志模块](/modules/logger/)（monolog 体系），
  本模块不接入 OTel logs。
- **零开销开关**：`OTEL_ENABLED=false`（默认）时所有 Bean 不注册、埋点入口短路，
  不产生任何运行时开销。
- **不依赖 ext-grpc**：OTLP 走 HTTP/protobuf（PSR-18 客户端自动发现 Guzzle）。

```mermaid
flowchart LR
    App[kuiper 应用]

    subgraph Instrumentation[埋点]
        HTTP_IN[TraceWebRequest<br/>SERVER span + http.server.*]
        DB[TraceDbQuery<br/>CLIENT span + db.client.*]
        REDIS[TracingRedis<br/>CLIENT span + db.client.*]
        HTTP_OUT[TraceGuzzleRequest<br/>CLIENT span + http.client.*]
        RPC[TraceRpcClient<br/>CLIENT span]
    end

    COL[OTel Collector<br/>:4318 OTLP/HTTP]
    VM[(VictoriaMetrics<br/>:8428)]
    VT[(VictoriaTraces<br/>:9428)]

    App --> Instrumentation
    Instrumentation -->|OTLP/HTTP protobuf| COL
    COL -->|prometheus remote write| VM
    COL -->|OTLP HTTP| VT
```

## 架构

| 组件 | 说明 |
|------|------|
| `kuiper\otel\Telemetry` | 运行时持有者/门面：构建 TracerProvider、MeterProvider，提供 `tracer()`/`meter()`/`shutdown()`；以容器 Bean + 静态实例两种方式暴露 |
| `kuiper\otel\TelemetryOptions` | 不可变配置值对象，构造时完成全部校验，非法配置抛可读异常 |
| `kuiper\otel\OtelConfiguration` | 配置类：读取环境变量合并到 `application.otel`，按需挂载埋点 |
| `kuiper\otel\ProviderFactory` | Provider 构建器（Resource、采样器、批处理导出） |
| `kuiper\otel\OtlpExporterFactory` | OTLP/HTTP(protobuf) 导出通道 |
| `kuiper\otel\MetricScheduler` | 指标周期导出调度（惰性节流 + 进程结束时兜底导出） |
| `kuiper\otel\TelemetryMetrics` | 指标集合（HTTP/DB/Redis），指标名遵循 OTel 语义约定 |

## 埋点覆盖

| 场景 | 实现 | 语义 | 挂载方式 |
|------|------|------|---------|
| HTTP 入站 | `middleware\TraceWebRequest`（PSR-15） | SERVER span，提取 `traceparent` | `application.web.middleware`（自动插到最前） |
| HTTP 出站 | `middleware\TraceGuzzleRequest`（Guzzle 中间件） | CLIENT span，注入 `traceparent` | `application.http_client.default.middleware`（自动追加） |
| 数据库 | `event\TraceDbQuery`（监听 `StatementQueriedEvent`） | CLIENT span | `application.listeners`（自动追加） |
| Redis | `redis\TracingRedis`（`\Redis` 子类，经 `RedisFactory` 的 `class` 选项替换连接） | CLIENT span（含命令名） | `\Redis` Bean 自动替换 |
| RPC 客户端 | `middleware\TraceRpcClient` | CLIENT span（rpc.* 属性），注入 traceparent | `application.rpc.default.middlewares`（自动追加） |
| RPC 服务端 | `middleware\TraceRpcServer` | SERVER span（rpc.* 属性），提取 traceparent | `application.rpc.server.middleware`（自动插到最前） |

trace 上下文按 **W3C Trace Context** 规范传播（`traceparent` 请求头），
HTTP 入站提取、HTTP/RPC 出站注入，跨服务 span 归属同一条 trace。

## 快速开始

### 1. 注册配置类

在应用 `src/container.php` 的 `configuration` 数组中加入 `OtelConfiguration`
（其余相关配置类按需）：

```php
<?php

declare(strict_types=1);

return [
    'component_scan' => [
        'App\\attributes',
    ],
    'configuration' => [
        kuiper\logger\LoggerConfiguration::class,
        kuiper\event\EventConfiguration::class,
        kuiper\db\DbConfiguration::class,
        kuiper\cache\CacheConfiguration::class,
        kuiper\http\client\HttpClientConfiguration::class,
        kuiper\otel\OtelConfiguration::class,
        kuiper\web\WebConfiguration::class,
    ],
];
```

### 2. 通过环境变量启用

```bash
export OTEL_ENABLED=true
export OTEL_SERVICE_NAME=ip-server
export OTEL_EXPORTER_OTLP_ENDPOINT=http://127.0.0.1:4318
```

即可看到 HTTP 入站、数据库、Redis（若启用缓存）、HTTP 出站的 trace 与 metrics。

更多配置项见 [配置指南](./configuration)。

## 本地可观测性栈

仓库内提供一套本地可跑的采集链路（`deploy/otel/`）：

- `otel/opentelemetry-collector-contrib`：接收 OTLP（4317 gRPC / 4318 HTTP）
- `victoriametrics/victoria-metrics`（8428）：存 metrics
- `victoriametrics/victoria-traces`（9428）：存 traces
- 可选 `deps` profile：MySQL（13306）/ Redis（16379），供本地联调

```bash
# 主栈
docker compose -f deploy/otel/docker-compose.yml up -d

# 带依赖（mysql/redis）
docker compose -f deploy/otel/docker-compose.yml --profile deps up -d
```

**查询路径**：

```bash
# traces：服务列表 / span 名称分布 / Web UI
curl -s "http://127.0.0.1:9428/select/jaeger/api/services"
curl -s "http://127.0.0.1:9428/select/jaeger/api/services/<service>/operations"
# 浏览器打开 http://127.0.0.1:9428/select/vmui/

# metrics：PromQL
curl -s "http://127.0.0.1:8428/api/v1/query" --get --data-urlencode 'query=db_client_operations_total'

# 采集链路是否正常：看 collector 日志（出现 Exporting failed 即写入端异常）
docker compose -f deploy/otel/docker-compose.yml logs collector
```

端到端演示（DB + Redis + HTTP 出/入站）见 `examples/otel-demo/`（含运行与验证命令）。
真实项目（RPC 服务端 + 客户端，含业务自定义埋点）的接入案例见
[接入案例：ip-server 与 ip-server-client](./ip-server-example)。

## 指标清单

指标名遵循 OpenTelemetry [语义约定](https://opentelemetry.io/docs/specs/semconv/)：

| 指标 | 类型 | 单位 | 维度 |
|------|------|------|------|
| `http.server.request.duration` | histogram | s | method、route、status_code |
| `http.server.requests` | counter | {request} | 同上 |
| `http.client.request.duration` | histogram | s | method、server.address、status_code |
| `http.client.requests` | counter | {request} | 同上 |
| `db.client.operation.duration` | histogram | s | db.system.name、db.operation.name |
| `db.client.operations` | counter | {operation} | 同上 |

> 旧版语义约定的 `http.server.duration` / `http.client.duration` 已废弃，
> 由 `http.server.request.duration` / `http.client.request.duration` 取代。

## Span 命名与属性

| 场景 | span 名 | 关键属性 |
|------|---------|---------|
| HTTP 入站 | `{METHOD} {归一化路径}`（数字/UUID 段替换为 `{id}`） | `http.request.method`、`url.path`、`url.scheme`、`http.response.status_code` |
| HTTP 出站 | `{METHOD} {host}` | `http.request.method`、`url.full`（已去 userinfo）、`server.address`、`server.port`、`http.response.status_code` |
| 数据库 | `{OPERATION} on {driver}`（如 `SELECT on mysql`） | `db.system` / `db.system.name`、`db.operation.name`、`db.statement` / `db.query.text`、`error.type` |
| Redis | 命令名大写（如 `SETEX`） | `db.system` / `db.system.name` = `redis`、`db.operation.name`、`server.address`、`server.port` |
| RPC 客户端 | `{ShortService}/{method}` | `rpc.system.name`、`rpc.service`、`rpc.method`、`server.address` |

失败 span 会设置 `Error` 状态、记录异常事件并写入 `error.type`。

## 下一步

- [配置指南](./configuration)：全部环境变量与配置项
- `examples/otel-demo/`：端到端可运行示例
