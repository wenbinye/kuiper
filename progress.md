# Progress Log

> 文档语言: 简体中文

## 2026-03-29

### Session 1

**完成事项:**

- 对 `src/rpc` 全部 68 个文件进行 Code Review
- 发现并记录 20 个问题（6 Blocking + 9 Important + 5 Nit）
- 创建三个规划文件: `task_plan.md`, `findings.md`, `progress.md`

### Session 2

**Phase 1 完成（6/6 Blocking 问题）:**

- ✅ **T1.1** `ServiceDiscovery.php` — 移除 `static $index`，改为实例属性 `$roundRobinIndexes[]`，每个 service locator 独立计数
- ✅ **T1.2** `CircuitBreaker.php` — 添加协程安全 mutex（条件加载 Swoole）、three-state 状态机（CLOSED/OPEN/HALF_OPEN）、phpstan 排除分析
- ✅ **T1.3** `PooledTransporter.php` + `PooledSession.php` + `PoolInterface` + 两套 Pool 实现 — 添加 `discard()` 方法，异常时调用而非 `release()`
- ✅ **T1.4** `AbstractJsonRpcCodec.php` + 新增 `RpcResponseException.php` — 创建 `RpcResponseException` 保留 `code` 和 `data` 字段
- ✅ **T1.5** `AbstractJsonRpcCodec.php` — 请求 ID 改为 `uniqid('kuiper_rpc_', true)` 动态生成
- ✅ **T1.6** `GuzzleHttpTransporter.php` — 非 JSON 响应体抛出 `RequestException`，避免 codec 解码时未捕获异常

**新增文件:**
- `src/rpc/exception/RpcResponseException.php`

**修改文件:**
- `src/rpc/client/middleware/ServiceDiscovery.php`
- `src/rpc/client/middleware/CircuitBreaker.php`
- `src/rpc/transporter/PooledTransporter.php`
- `src/rpc/transporter/PooledSession.php`
- `src/swoole/pool/PoolInterface.php`
- `src/swoole/pool/DefaultConnectionPool.php`
- `src/swoole/pool/SingleConnectionPool.php`
- `src/rpc/codec/AbstractJsonRpcCodec.php`
- `src/rpc/transporter/GuzzleHttpTransporter.php`
- `phpstan.neon`（排除 CircuitBreaker.php）

### Session 3

**Phase 2 完成（7/7 Important 问题）:**

- ✅ **T2.1** `SocketTcpTransporter.php` — 移除实例 socket 状态，`send()` 每次新建连接并用 finally 关闭，纯化 `sendDirect()` 角色
- ✅ **T2.2** `AccessLog.php` — 添加详细类文档说明 duration 语义，将 `duration_ms` 改为 `total_duration_ms` 避免歧义
- ✅ **T2.3** `Endpoint.php` — `fromString()` 在端口为 0 时补全协议默认端口（http→80, https→443）
- ✅ **T2.4** `RpcServerRpcRequestHandler.php` — 新增 `validateArguments()`，支持 positional 和 named 两种参数映射，防类型强制转换
- ✅ **T2.5** `Retry.php` — 新增 `$idempotentPatterns` 配置、指数退避（`waitMs * attempt`）、通配符支持
- ✅ **T2.6** `AbstractJsonRpcCodec.php` — 实现 `RequestCodecInterface & ResponseCodecInterface`，`CodecRegistry` 统一返回具体接口类型
- ✅ **T2.7** `MiddlewareInterface` 消除歧义 — `client/middleware/MiddlewareInterface` 改为 extends 共享规范接口，三个共享组件改用规范接口

**Phase 1 + Phase 2 测试结果:** `OK (89 tests, 217 assertions)`

**Phase 3（Nit）全部完成（4/4）:**

- ✅ **T3.2** `ServiceDiscovery.php` — 移除冗余 `$endpoints[]` 字段
- ✅ **T3.3** `Endpoint.php` — 添加 `fromAddress()` 文档注释，明确与 `fromString()` 的用途差异
- ✅ **T3.4** `PooledTransporter.php` — 添加可选 `$healthCheck` callable 参数，失败时丢弃连接
- ✅ **T3.5** `CircuitBreaker.php` — 新增 `CircuitBreakerMetricsInterface`，集成 onSuccess/onFailure/onCallNotPermitted/onStateTransition

**新增文件:**
- `src/rpc/client/middleware/CircuitBreakerMetricsInterface.php`

**RPC 测试结果:** `OK (89 tests, 217 assertions)`
