# Findings — RPC 模块 Code Review 发现

> 文档语言: 简体中文
> 日期: 2026-03-29

## Review 概述

对 `src/rpc` 全部 68 个 PHP 文件进行系统性代码审查，发现 20 个问题。

## 架构设计亮点

- **四层分层**: Codec → Transporter → Middleware → Handler，层与层之间通过接口解耦
- **Decorator 模式**: `PooledTransporter` 透明包装任意 Transporter，支持连接复用
- **Middleware Pipeline**: 客户端和服务端统一 `MiddlewareStack` + `DelegateRequestHandler` 实现
- **Immutable Value Objects**: `RpcRequest`、`RpcResponse`、`RpcMethod`、`ServiceLocatorImpl` 等使用 `with*` 工厂方法
- **JSON-RPC 2.0**: 协议实现符合规范

## 6 个 Blocking 问题详解

### F1: ServiceDiscovery 静态 round_robin 竞态

**位置**: `src/rpc/client/middleware/ServiceDiscovery.php:54-56`

```php
static $index = 0;
return $endpoints[$index++ % count($endpoints)];
```

Swoole 协程环境下多协程共享进程，`$index` 竞态。

### F2: CircuitBreaker 非协程安全 + 无半开状态

**位置**: `src/rpc/client/middleware/CircuitBreaker.php`

缺少半开 (half-open) 状态，`recoveryTimeout` 过期后直接回到 closed，瞬间大量请求穿透。

### F3: PooledTransporter 连接泄漏

**位置**: `src/rpc/transporter/PooledTransporter.php:36-41`

异常时调用 `release()` 而非 `discard()`，损坏连接归还池中。

### F4: JSON-RPC error.code 和 error.data 丢失

**位置**: `src/rpc/codec/AbstractJsonRpcCodec.php:70-75`

只用 `message` 字段，丢失 `code` 和 `data`。

### F5: 请求 ID 硬编码

**位置**: `src/rpc/codec/AbstractJsonRpcCodec.php:66`

`'id' => 1` 硬编码，无法匹配批量请求响应。

### F6: HTTP 4xx/5xx 响应被当作成功

**位置**: `src/rpc/transporter/GuzzleHttpTransporter.php:46-59`

非 200 响应通过 `RequestException` 转换后直接返回，未检查 JSON-RPC error 字段。

## 9 个 Important 问题索引

| ID | 位置 | 问题 |
|---|---|---|
| F7 | `SocketTcpTransporter.php` | 持久连接与连接池模式歧义 |
| F8 | `AccessLog.php` | 记录全链路耗时而非传输耗时 |
| F9 | `Endpoint::fromString()` | 端口为 0 无默认端口补全 |
| F10 | `RpcServerRpcRequestHandler.php:46` | `invokeArgs` 无类型校验 |
| F11 | `Retry.php` | 无幂等性判断 |
| F12 | `CodecInterface` | 接口类型不一致 |
| F13 | 两份 `MiddlewareInterface` | 命名空间歧义 |

## 5 个 Nit 问题索引

| ID | 位置 | 问题 |
|---|---|---|
| F14 | `AbstractJsonRpcCodec.php:73` | 使用通用 Exception |
| F15 | `ServiceDiscovery.php` | 缓存命中未复用 endpoint 引用 |
| F16 | `Endpoint.php` | 两个工厂方法职责重叠 |
| F17 | `PooledTransporter.php` | 无连接健康检查 |
| F18 | `CircuitBreaker.php` | 无指标导出 |
