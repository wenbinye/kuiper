# Phase 07 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | PHPUnit 11 |
| **Config file** | phpunit.xml (项目根目录) |
| **Quick run command** | `./vendor/bin/phpunit tests/rpc/` |
| **Full suite command** | `./vendor/bin/phpunit tests/rpc/` |
| **Estimated runtime** | ~30 seconds |

---

## Sampling Rate

- **After every task commit:** Run `find tests/rpc/ -name "*.php" -exec php -l {} \;` (lint) + `./vendor/bin/phpunit tests/rpc/`
- **After every plan wave:** `./vendor/bin/phpunit tests/rpc/`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** ~30 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | Status |
|---------|------|------|-------------|-----------|-------------------|--------|
| 07-01-01 | 01 | 1 | RPC-01 Message Layer | unit | `php -l src/rpc/message/RpcRequest.php && php -l src/rpc/message/RpcResponse.php && php -l src/rpc/message/RpcMethod.php && php -l src/rpc/message/ServiceLocatorImpl.php && php -l src/rpc/message/RpcContext.php && echo "OK"` | pending |
| 07-01-02 | 01 | 1 | RPC-01 Message Layer | unit | `./vendor/bin/phpunit tests/rpc/message/` | pending |
| 07-02-01 | 02 | 1 | RPC-02 Transporter Messages | unit | `php -l src/rpc/transporter/TransporterInterface.php && php -l src/rpc/transporter/Closable.php && php -l src/rpc/transporter/TransporterFactoryInterface.php && php -l src/rpc/exception/ConnectionException.php && php -l src/rpc/exception/RequestException.php && php -l src/rpc/exception/TimedOutException.php && echo "OK"` | pending |
| 07-02-02 | 02 | 1 | RPC-02 Transporter Messages | unit | `./vendor/bin/phpunit tests/rpc/message/ && ./vendor/bin/phpunit tests/rpc/transporter/EndpointTest.php && ./vendor/bin/phpunit tests/rpc/transporter/TransportRequestTest.php && ./vendor/bin/phpunit tests/rpc/transporter/TransportResponseTest.php && echo "OK"` | pending |
| 07-03-01 | 03 | 2 | RPC-03 Codec + Transporter | unit | `php -l src/rpc/codec/CodecInterface.php && php -l src/rpc/codec/SerializerInterface.php && php -l src/rpc/codec/JsonRpcCodec.php && echo "OK"` | pending |
| 07-03-02 | 03 | 2 | RPC-03 Codec + Transporter | unit | `php -l src/rpc/transporter/GuzzleHttpTransporter.php && php -l src/rpc/transporter/SocketTcpTransporter.php && php -l src/rpc/transporter/PooledTransporter.php && echo "OK"` | pending |
| 07-03-03 | 03 | 2 | RPC-03 Codec + Transporter | unit | `php -l src/rpc/codec/CodecRegistry.php && ./vendor/bin/phpunit tests/rpc/codec/` | pending |
| 07-03-04 | 03 | 2 | RPC-03 Codec + Transporter | unit | `./vendor/bin/phpunit tests/rpc/transporter/GuzzleHttpTransporterTest.php && ./vendor/bin/phpunit tests/rpc/transporter/SocketTcpTransporterTest.php && echo "OK"` | pending |
| 07-04-01 | 04 | 2 | RPC-01 Client Core | unit | `php -l src/rpc/client/RpcExecutorInterface.php && php -l src/rpc/client/DefaultRpcRequestHandler.php && php -l src/rpc/client/RpcExecutor.php && php -l src/rpc/client/RpcExecutorFactoryInterface.php && php -l src/rpc/client/RpcExecutorFactory.php && php -l src/rpc/client/RpcRequestFactoryInterface.php && php -l src/rpc/client/RpcResponseFactoryInterface.php && php -l src/rpc/client/RpcResponseNormalizer.php && echo "OK"` | pending |
| 07-04-02 | 04 | 2 | RPC-03 Middleware Infrastructure | unit | `php -l src/rpc/middleware/MiddlewareStack.php && php -l src/rpc/middleware/DelegateRequestHandler.php && php -l src/rpc/middleware/MiddlewareSupport.php && php -l src/rpc/middleware/MiddlewareFactoryInterface.php && php -l src/rpc/middleware/AbstractMiddlewareFactory.php && echo "OK"` | pending |
| 07-04-03 | 04 | 2 | RPC-01 Client Core | unit | `./vendor/bin/phpunit tests/rpc/client/DefaultRpcRequestHandlerTest.php && ./vendor/bin/phpunit tests/rpc/client/RpcExecutorTest.php && ./vendor/bin/phpunit tests/rpc/middleware/MiddlewareStackTest.php && echo "OK"` | pending |
| 07-05-01 | 05 | 3 | RPC-03 Middleware | unit | `php -l src/rpc/client/middleware/RetryMiddleware.php && php -l src/rpc/client/middleware/CircuitBreakerMiddleware.php && php -l src/rpc/di/RpcClientFactory.php && echo "OK"` | pending |
| 07-05-02 | 05 | 3 | RPC-06 DI Integration | unit | `php -l src/rpc/di/RpcClientConfiguration.php && echo "OK"` | pending |
| 07-05-03 | 05 | 3 | RPC-03 Middleware | unit | `./vendor/bin/phpunit tests/rpc/client/middleware/ && echo "OK"` | pending |
| 07-06-01 | 06 | 3 | RPC-04 Server Layer | unit | `php -l src/rpc/server/ServerRequestHandlerInterface.php && php -l src/rpc/server/ServiceRegistryInterface.php && php -l src/rpc/server/Service.php && php -l src/rpc/server/RpcServerResponseFactoryInterface.php && php -l src/rpc/server/RpcServerRpcRequestHandler.php && php -l src/rpc/server/RpcServer.php && echo "OK"` | pending |
| 07-06-02 | 06 | 3 | RPC-01 ProxyGenerator | unit | `php -l src/rpc/attribute/RpcClient.php && php -l src/rpc/attribute/RpcService.php && php -l src/rpc/client/ProxyGeneratorInterface.php && php -l src/rpc/client/ProxyGenerator.php && echo "OK"` | pending |
| 07-06-03 | 06 | 3 | RPC-04 Server Layer | unit | `./vendor/bin/phpunit tests/rpc/server/ServiceRegistryTest.php && ./vendor/bin/phpunit tests/rpc/server/RpcServerRpcRequestHandlerTest.php && ./vendor/bin/phpunit tests/rpc/client/ProxyGeneratorTest.php && echo "OK"` | pending |

*Status: pending / green / red*

---

## Wave 0 Requirements

- [ ] `tests/rpc/` 目录不存在 — 需要创建测试目录结构
- [ ] `tests/rpc/message/RpcRequestTest.php` — 测试不可变操作（withRpcMethod, withEndpoint, withAttribute）
- [ ] `tests/rpc/message/RpcMethodTest.php` — 测试 RpcMethod 的 withArguments/withResult
- [ ] `tests/rpc/message/RpcResponseTest.php` — 测试 RpcResponse 的 withResult/withError
- [ ] `tests/rpc/message/ServiceLocatorTest.php` — 测试 ServiceLocator 的 equals
- [ ] `tests/rpc/transporter/EndpointTest.php` — 测试 fromAddress, fromString, equals
- [ ] `tests/rpc/message/RpcContextTest.php` — 测试 RpcContext 工具类
- [ ] `tests/rpc/transporter/TransportRequestTest.php` — 测试 TransportRequestInterface 实现
- [ ] `tests/rpc/transporter/TransportResponseTest.php` — 测试 TransportResponseInterface 实现

*PHPUnit 11 已通过 composer 安装（`./vendor/bin/phpunit` 可用）。无需额外安装框架。*

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| 端到端 RPC 调用（Client → Server） | REQ-06 | 需要真实网络或 mock 传输层 | 启动 mock server，通过集成测试验证 |
| ProxyGenerator 生成代码正确性 | REQ-05 | 生成代码需要运行时验证 | 生成的类可被 PHP 解释器加载即可 |
| Swoole 协程传输器运行时检测 | REQ-03 | 需要 Swoole 运行时 | `php -r "echo extension_loaded('swoole') ? 'OK' : 'SKIP';"` |

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 30s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
