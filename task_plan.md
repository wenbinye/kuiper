# Task Plan

> 文档语言: 简体中文
> 最后更新: 2026-03-30

## 概述

修复 `src/rpc` 模块的 20 个代码问题（6 个 Blocking + 9 个 Important + 5 个 Nit）。

## 阶段划分

### Phase 1: 核心并发安全修复（Blocking）✅

- [x] ~~**T1.1** `ServiceDiscovery.php` — 静态变量 `$index` 改为实例属性~~
- [x] ~~**T1.2** `CircuitBreaker.php` — 添加协程安全锁 + 半开状态~~
- [x] ~~**T1.3** `PooledTransporter.php` — 连接泄漏：区分 release/discard~~
- [x] ~~**T1.4** `AbstractJsonRpcCodec.php` — 保留 JSON-RPC error.code 和 error.data~~
- [x] ~~**T1.5** `AbstractJsonRpcCodec.php` — 动态生成请求 ID~~
- [x] ~~**T1.6** `GuzzleHttpTransporter.php` — 正确处理 4xx/5xx HTTP 响应~~

### Phase 2: 重要逻辑修复（Important）✅

- [x] ~~**T2.1** `SocketTcpTransporter.php` — 移除持久连接状态，纯化 sendDirect()~~
- [x] ~~**T2.2** `AccessLog.php` — 添加 duration 语义文档，`total_duration_ms` 字段~~
- [x] ~~**T2.3** `Endpoint.php` — 端口为 0 时使用协议默认端口~~
- [x] ~~**T2.4** `RpcServerRpcRequestHandler.php` — validateArguments 支持 positional 和 named 映射~~
- [x] ~~**T2.5** `Retry.php` — idempotentPatterns 配置 + 指数退避~~
- [x] ~~**T2.6** `CodecInterface` 清理 — 统一返回类型~~
- [x] ~~**T2.7** `MiddlewareInterface` 消除歧义~~

### Phase 3: Nit / 可改进项（待处理）

- [x] ~~**T3.1** `RpcResponseException` 替代通用 `Exception` — T1.4 已部分实现~~
- [x] ~~**T3.2** ServiceDiscovery — 移除冗余 `$endpoints[]` 字段~~
- [x] ~~**T3.3** Endpoint — 添加 `fromAddress()` 文档注释，明确用途~~
- [x] ~~**T3.4** PooledTransporter — 添加可选健康检查 callable~~
- [x] ~~**T3.5** CircuitBreaker — 新增 `CircuitBreakerMetricsInterface`~~

## 关键决策记录

### Decision 1: 连接池连接状态处理策略 ✅
- 问题: `PooledTransporter` 在异常时无法区分"连接可用"和"连接损坏"
- 方案: 引入 `PoolInterface::discard($connection)` 方法，区分 release 和 discard
- 影响: 修改 `PoolInterface`、`DefaultConnectionPool`、`SingleConnectionPool`
- 状态: **已实施**

### Decision 2: 两份 MiddlewareInterface 合并 ✅
- 问题: `kuiper\rpc\client\middleware\MiddlewareInterface` 和 `kuiper\rpc\middleware\MiddlewareInterface` 签名完全相同但在不同命名空间
- 方案: `client/middleware/MiddlewareInterface` extends 共享规范接口，三个共享组件改用规范接口
- 状态: **已实施**

### Decision 3: CircuitBreaker Swoole mutex 可用性
- 问题: Swoole 6.x 移除了 `Swoole\Coroutine\Mutex` 类
- 方案: 使用 `Swoole\Coroutine\Channel(1)` 作为二元信号量，需在协程上下文中初始化
- 状态: **已实施**
