# Phase 07: 按 rpc.md 实施 rpc 模块 - Research

**研究日期:** 2026-03-28
**领域:** PHP RPC 微服务框架实现
**Confidence:** HIGH

## Summary

本阶段目标是在 kuiper-v9 中完整实现 RPC 模块，参考 kuiper-php8 的 ~80 文件实现，设计上做了重大升级：移除 PSR-7 依赖、引入独立的编解码层（Codec）、将传输层消息从 RpcRequest 中分离。

kuiper-v9 composer.json 没有依赖 kuiper-php8/rpc，所以这是一个完全独立实现。新 RPC 模块复用 kuiper-v9 现有依赖（Guzzle、PHP-DI、laminas-code、nikic/php-parser），但 resilience 相关类（CircuitBreakerFactory、RetryFactory）在 kuiper-v9 中尚不存在，需要决定是先实现还是先 stub。

**核心推荐：** 按层次推进实现，从 Codec 层和传输层开始，逐步向上构建客户端和服务端，利用现有 web 中间件模式作为参考。

## Standard Stack

### 核心依赖（已存在于 composer.json）

| 库 | 版本 | 用途 | 来源 |
|----|------|------|------|
| `guzzlehttp/guzzle` | ^7.10 | HTTP 传输器底层 | composer.json |
| `php-di/php-di` | ^7.1 | 依赖注入容器 | composer.json |
| `laminas/laminas-code` | ^4.16 | 动态代理类生成 | composer.json |
| `nikic/php-parser` | ^5.3.0 | 反射和类型解析 | composer.json |
| `psr/cache` | ^3.0 | 缓存接口 | composer.json |
| `psr/simple-cache` | ^3.0 | 简单缓存接口 | composer.json |
| `runtime/swoole` | ^0.4.0 (dev) | Swoole 协程支持 | composer.json |

### 待确认依赖

| 库 | 状态 | 说明 |
|----|------|------|
| `kuiper/resilience` | **缺失** | CircuitBreakerFactory、RetryFactory 在 kuiper-v9 中不存在 |
| `webmozart/assert` | 参考使用 | kuiper-php8 中的断言库，kuiper-v9 中未发现 |

**注：** Swoole 扩展为 dev 依赖，运行时可选。

## Architecture Patterns

### 已建立的项目模式

**kuiper-v9 风格（参考 Web 中间件）：**

```php
// MiddlewareInterface（已存在于 src/rpc/client/middleware/）
interface MiddlewareInterface
{
    public function process(RpcRequestInterface $request, RequestHandlerInterface $handler): RpcResponseInterface;
}

// AbstractMiddlewareFactory（参考 src/web/middleware/）
abstract class AbstractMiddlewareFactory implements MiddlewareFactoryInterface
{
    public function __construct(private readonly int $priority = 1024) {}
    public function getPriority(): int { return $this->priority; }
}
```

**设计决策（已体现在现有代码）：**

1. **namespace 独立** — 新模块在 `kuiper\rpc\*`，与 kuiper-php8 的 `kuiper\rpc\*` 是不同 vendor package 中的同名命名空间
2. **PSR-7 完全移除** — 新设计不依赖 PSR-7，RpcRequest 不再扩展 `RequestInterface`
3. **传输层消息独立** — `TransportRequestInterface`/`TransportResponseInterface` 与 RpcRequest 完全解耦
4. **不可变对象** — 使用 `withXxx()` 模式（已在现有 RpcRequest.php 中体现）
5. **组件扫描** — 通过 `#[Component]`/`#[Configuration]` 注册 Bean（参考 DI 模块）

### 现有代码分析

| 文件 | 状态 | 说明 |
|------|------|------|
| `message/RpcRequestInterface.php` | 已完成 | 接口定义正确 |
| `message/RpcRequest.php` | 已完成 | 不可变实现，使用 `clone` + 属性替换 |
| `message/RpcMethodInterface.php` | 已完成 | 接口定义正确 |
| `message/RpcResponseInterface.php` | 已完成 | 接口定义正确 |
| `message/ServiceLocatorInterface.php` | 已完成 | 接口定义正确 |
| `transporter/Endpoint.php` | 已完成 | 包含 `protocol`, `host`, `port`, `connectTimeout`, `receiveTimeout`, `options` |
| `client/middleware/MiddlewareInterface.php` | 已完成 | 与参考实现一致 |
| `client/middleware/ServiceDiscovery.php` | 已完成 | 实现了负载均衡（round_robin/random），依赖 `ServiceResolverInterface` 和 `CacheInterface` |
| `client/middleware/AccessLog.php` | 已完成 | 使用 `LoggerAwareTrait` |
| `client/RequestHandlerInterface.php` | 已完成 | `handle(RpcRequestInterface): RpcResponseInterface` |
| `servicediscovery/ServiceResolverInterface.php` | 已完成 | |
| `servicediscovery/ServiceEndpoint.php` | 已完成 | |
| `exception/ResolveAddressFailedException.php` | 已完成 | |

### 参考实现关键模式（kuiper-php8）

**MiddlewareStack（参考 src/MiddlewareStack.php）：**
```php
class MiddlewareStack implements RpcRequestHandlerInterface
{
    public function __construct(
        private readonly array $middlewares,
        private readonly RpcRequestHandlerInterface $final
    ) {}

    private function callNext(RpcRequestInterface $request, int $index): RpcResponseInterface
    {
        if (!isset($this->middlewares[$index])) {
            return $this->final->handle($request);
        }
        $handler = new DelegateRequestHandler(fn($req) => $this->callNext($req, $index + 1));
        return $this->middlewares[$index]->process($request, $handler);
    }
}
```

**MiddlewareSupport trait（参考 src/MiddlewareSupport.php）：**
```php
trait MiddlewareSupport
{
    private array $middlewares = [];
    private ?MiddlewareStack $middlewareStack = null;

    public function addMiddleware(MiddlewareInterface $middleware): self { ... }
    private function buildMiddlewareStack(RpcRequestHandlerInterface $finalHandler): MiddlewareStack { ... }
}
```

**ProxyGenerator 核心（参考 src/client/ProxyGenerator.php）：**
- 使用 `laminas/laminas-code` 的 `ClassGenerator` 生成代理类
- 代理类实现接口，持有 `rpcExecutorFactory` 属性
- `__call` 魔术方法由 Laminas Code 生成显式方法替代
- 返回值处理：支持 out 参数和 void 返回类型

**GuzzleHttpTransporter（参考 src/transporter/GuzzleHttpTransporter.php）：**
```php
class GuzzleHttpTransporter implements TransporterInterface
{
    public function __construct(private readonly ClientInterface $httpClient) {}
    public function close(): void {}
    public function createSession(RequestInterface $request): Session
    {
        return new SimpleSession($this->httpClient->send($request));
    }
}
```

**SocketTcpTransporter（参考 src/transporter/SocketTcpTransporter.php）：**
- 继承 `AbstractTcpTransporter`
- 使用原生 `socket_*` 函数
- 使用 4 字节 big-endian 长度前缀协议（`unpack('Nlen', ...)`）
- 支持 `connectTimeout`/`receiveTimeout`

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| 代理类生成 | 手动拼接 PHP 代码字符串 | `laminas/laminas-code` 的 ClassGenerator/MethodGenerator | 已有依赖，正确处理类型、参数、返回类型 |
| 传输层 | 从零实现 HTTP/TCP socket | 基于 Guzzle（HTTP）和原生 socket（TCP） | Guzzle 处理连接池、重试、超时已成熟 |
| 中间件栈 | 自定义中间件编排逻辑 | 复用 kuiper-php8 验证过的 MiddlewareStack + DelegateRequestHandler 模式 | 模式稳定，避免重新踩坑 |
| PSR-7 消息 | 使用 PSR-7 Request/Response | 传输层自行定义 TransportRequestInterface/TransportResponseInterface | 新设计明确要求解耦 PSR-7 |
| 长度前缀协议 | 自行设计二进制协议 | 沿用 kuiper-php8 的 4 字节 big-endian 长度前缀 | 已有生产验证 |

## Common Pitfalls

### Pitfall 1: resilience 模块缺失
**What goes wrong:** `CircuitBreakerMiddleware` 和 `RetryMiddleware` 依赖 `CircuitBreakerFactory` 和 `RetryFactory`，这些类在 kuiper-v9 中不存在。
**Why it happens:** kuiper-v9 没有 `kuiper/resilience` 包。
**How to avoid:**
- 方案 A：先实现 `kuiper/resilience` 模块（推荐）
- 方案 B：在 RPC 中先定义 stub 接口，暂时不实现
- 方案 C：移除这两个中间件的完整实现，改为简单的重试/熔断逻辑内联
**Recommendation:** 方案 B — 定义 `CircuitBreakerFactoryInterface` 和 `RetryFactoryInterface`，实现内部 TODO，继续其他部分。

### Pitfall 2: namespace 污染风险
**What goes wrong:** 开发者可能同时引入 kuiper-php8 和 kuiper-v9，导致 `kuiper\rpc\*` 类冲突。
**Why it happens:** 两者使用相同的命名空间 `kuiper\rpc`。
**How to avoid:** 在文档中明确说明这是 kuiper-v9 的新 RPC 模块，如果同时使用两个版本，需要通过 composer replace 或 aliasing 机制隔离。确保实现独立、不依赖 kuiper-php8 的任何类。

### Pitfall 3: 连接池与 Swoole 混淆
**What goes wrong:** `PooledTransporter` 依赖 `PoolInterface`（来自 kuiper\swoole\pool），但不同 Swoole 模式（同步/协程）需要不同的连接池。
**Why it happens:** Swoole 有多种运行时模式。
**How to avoid:** `PooledTransporter` 应该在 Phase 7.5（如果有）或 Wave 2+ 中实现，Wave 0 先实现不带连接池的单一 Transporter。

### Pitfall 4: 代理类缓存冲突
**What goes wrong:** `ProxyGenerator` 生成的类名包含文件 hash，多进程/多环境部署时 hash 不同。
**Why it happens:** `md5_file()` 用于生成 hash，同一接口在不同环境生成的代理类名不同。
**How to avoid:** 参考 kuiper-php8 的做法，使用 `GeneratedClass` 存储生成的代码，由容器或显式调用注册到 autoloader。

### Pitfall 5: TCP 协议粘包处理
**What goes wrong:** TCP 长连接中多个 RPC 请求/响应可能粘在一起。
**Why it happens:** 无消息边界协议时需要自行处理。
**How to avoid:** 沿用 kuiper-php8 的 4 字节 big-endian 长度前缀（`unpack('Nlen')`），每个请求/响应都以此为帧头。

## Code Examples

### 客户端调用流程（参考 rpc.md）

```php
// 1. 客户端代理接口
#[RpcClient(ns: 'order', service: 'order.OrderService', version: '2.1.0', serialization: 'jsonrpc')]
interface OrderService
{
    public function createOrder(array $items): Order;
}

// 2. ProxyGenerator 生成代理类（持有 RpcExecutorFactory）
// 3. 调用时通过 __call -> RpcExecutorFactory::createExecutor()
// 4. RpcExecutor 持有 MiddlewareStack，执行中间件链
// 5. 最后委托 DefaultRpcRequestHandler（持有 Transporter + CodecRegistry）
```

### 服务端注册（参考 rpc.md）

```php
// 1. 服务实现
class OrderServiceImpl implements OrderService { ... }

// 2. 通过 @RpcService 注解或配置注册到 ServiceRegistry
// 3. RpcServer 接收 TransportRequest，通过 Codec 解码为 RpcRequest
// 4. RpcServerRpcRequestHandler 匹配 ServiceLocator，找到 Service 实例
// 5. 反射调用方法，返回 RpcResponse
```

### 传输层接口（核心契约）

```php
interface TransporterInterface extends Closable
{
    public function send(TransportRequestInterface $request): TransportResponseInterface;
    public function close(): void;
}
```

### Codec 层（编解码）

```php
interface CodecInterface
{
    public function encode(RpcRequestInterface $request): TransportRequestInterface;
    public function decode(TransportResponseInterface $response): RpcResponseInterface;
    public function supports(string $protocol, string $serialization): bool;
}

abstract class AbstractJsonRpcCodec implements CodecInterface
{
    // JSON-RPC 2.0: {"jsonrpc": "2.0", "method": "...", "params": [...], "id": 1}
    protected function buildJsonRpcData(RpcRequestInterface $request): array { ... }
    protected function parseJsonRpcResponse(array $data): RpcResponseInterface { ... }
}
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| RpcRequest 依赖 PSR-7 RequestInterface | RpcRequest 独立于 PSR-7 | Phase 07 新设计 | 传输层协议变更不影响 RPC 消息层 |
| Transporter.createSession() 返回 Session | Transporter.send() 直接返回 TransportResponse | Phase 07 新设计 | 简化调用链 |
| 无 Codec 层 | 引入独立的编解码层 | Phase 07 新设计 | 支持多种序列化格式（JSON-RPC、Hessian、Protobuf） |
| 中间件通过 MiddlewareSupport trait 内联 | MiddlewareStack 独立类 + DelegateRequestHandler | Phase 07 新设计 | 中间件栈可复用、可测试 |
| 代理类用 __call 魔术方法 | 生成显式方法代理类 | Phase 07 新设计 | IDE 友好、类型安全 |

## Open Questions

1. **CircuitBreakerFactory 和 RetryFactory 是否在 Phase 07 中实现？**
   - What we know: kuiper-php8 中有 `kuiper\resilience\circuitbreaker\CircuitBreakerFactory` 和 `kuiper\resilience\retry\RetryFactory`，kuiper-v9 的 resilience 模块不存在
   - What's unclear: 是否应该先实现 resilience 模块，还是在 RPC 中定义 stub 接口
   - Recommendation: **定义接口（stub）+ 在中间件中标注 @todo**，Wave 2+ 再实现 resilience 模块

2. **Server 端的 RpcServer 如何与 Web 框架集成？**
   - What we know: rpc.md 中 RpcServer 接收 TransportRequest，路由到 RpcServerRpcRequestHandler
   - What's unclear: 是否复用现有的 Slim 4 路由机制，还是独立的 RPC 服务器
   - Recommendation: **独立 RpcServer**，作为 Web 框架的并行入口点，Swoole 模式下可集成

3. **连接池（PooledTransporter）的实现时机？**
   - What we know: kuiper-v9 有 `kuiper\swoole\pool\PoolInterface`，可以复用
   - What's unclear: 是否在 Phase 07 中实现，还是推到 Phase 07.5
   - Recommendation: **Wave 2+ 实现**，Wave 0/1 先实现无连接池的单一 Transporter

4. **Swoole 运行时检测？**
   - What we know: Swoole 扩展是 dev 依赖，`runtime/swoole` 用于运行时检测
   - What's unclear: Transporter 如何在 Swoole/非 Swoole 环境下自适应
   - Recommendation: **通过环境检测或容器配置选择 Transporter 类型**，不混用

5. **是否需要实现 @RpcService 属性用于服务端注册？**
   - What we know: rpc.md 提到 `@RpcService` 注解
   - What's unclear: 是否在 Phase 07 中实现该属性
   - Recommendation: **是的**，在 `src/rpc/attribute/RpcService.php` 中定义

## Validation Architecture

### Test Framework

| Property | Value |
|----------|-------|
| Framework | PHPUnit 11 |
| Config file | phpunit.xml（项目根目录） |
| Quick run command | `./vendor/bin/phpunit tests/rpc/` |
| Full suite command | `./vendor/bin/phpunit` |

### Phase Requirements to Test Map

| Req ID | Behavior | Test Type | Automated Command |
|--------|----------|-----------|-------------------|
| REQ-01 | RpcRequest/RpcResponse 不可变操作 | unit | `tests/rpc/message/RpcRequestTest.php` |
| REQ-02 | TransportRequest/Response 编码解码 | unit | `tests/rpc/transporter/TransportRequestTest.php` |
| REQ-03 | Codec encode/decode 流程 | unit | `tests/rpc/codec/JsonRpcCodecTest.php` |
| REQ-04 | MiddlewareStack 中间件链执行 | unit | `tests/rpc/middleware/MiddlewareStackTest.php` |
| REQ-05 | ProxyGenerator 生成代理类 | unit | `tests/rpc/client/ProxyGeneratorTest.php` |
| REQ-06 | RpcExecutor 完整调用流程 | unit | `tests/rpc/client/RpcExecutorTest.php` |
| REQ-07 | GuzzleHttpTransporter HTTP 发送 | unit | `tests/rpc/transporter/GuzzleHttpTransporterTest.php` |
| REQ-08 | SocketTcpTransporter TCP 发送 | unit | `tests/rpc/transporter/SocketTcpTransporterTest.php` |
| REQ-09 | ServiceRegistry 服务注册查找 | unit | `tests/rpc/server/ServiceRegistryTest.php` |
| REQ-10 | RpcServer 请求解码+路由+响应 | integration | `tests/rpc/server/RpcServerTest.php` |

### Sampling Rate
- **Per task commit:** `tests/rpc/.../` 对应测试文件
- **Per wave merge:** `./vendor/bin/phpunit tests/rpc/`
- **Phase gate:** 全部 RPC 测试通过

### Wave 0 Gaps

- [ ] `tests/rpc/` 目录不存在 — 需要创建测试目录结构
- [ ] `tests/rpc/message/RpcRequestTest.php` — 测试不可变操作（withRpcMethod, withEndpoint, withAttribute）
- [ ] `tests/rpc/message/RpcMethodTest.php` — 测试 RpcMethod 的 withArguments/withResult
- [ ] `tests/rpc/message/RpcResponseTest.php` — 测试 RpcResponse 的 withResult/withError
- [ ] `tests/rpc/message/ServiceLocatorTest.php` — 测试 ServiceLocator 的 equals
- [ ] `tests/rpc/transporter/EndpointTest.php` — 测试 fromAddress, fromString, equals
- [ ] `tests/rpc/message/RpcContextTest.php` — 测试 RpcContext 工具类
- [ ] `tests/conftest.php` — 可以复用项目现有的 vendor autoload，暂不需要独立 conftest

**框架安装：** PHPUnit 11 已通过 composer 安装（`./vendor/bin/phpunit` 可用）。

## Sources

### Primary (HIGH confidence)

- `src/rpc/**/*.php` (kuiper-v9) — 现有已实现的 RPC 接口和类
- `src/web/middleware/AbstractMiddlewareFactory.php` — Web 中间件工厂模式参考
- `src/web/middleware/MiddlewareFactory.php` — Web 中间件工厂接口参考
- `src/web/middleware/AccessLog.php` — Web AccessLog 实现参考
- `src/di/ContainerBuilder.php` — DI 容器构建和组件扫描机制
- `composer.json` — 依赖版本和可用库

### Secondary (MEDIUM confidence)

- `kuiper-php8/rpc/src/MiddlewareStack.php` — 中间件栈实现模式
- `kuiper-php8/rpc/src/MiddlewareSupport.php` — 中间件支持 trait
- `kuiper-php8/rpc/src/DelegateRequestHandler.php` — 委托处理器
- `kuiper-php8/rpc/src/transporter/GuzzleHttpTransporter.php` — Guzzle HTTP 传输器
- `kuiper-php8/rpc/src/transporter/SocketTcpTransporter.php` — Socket TCP 传输器
- `kuiper-php8/rpc/src/transporter/AbstractTcpTransporter.php` — TCP 传输器基类
- `kuiper-php8/rpc/src/client/ProxyGenerator.php` — 代理生成器（使用 laminas-code）
- `kuiper-php8/rpc/src/client/RpcExecutor.php` — RPC 执行器
- `kuiper-php8/rpc/src/client/RpcExecutorFactory.php` — 执行器工厂
- `kuiper-php8/rpc/src/server/RpcServerRpcRequestHandler.php` — 服务端请求处理器
- `kuiper-php8/rpc/src/attribute/RpcClient.php` — RPC 客户端属性
- `kuiper-php8/rpc/src/RpcMethod.php` — RPC 方法实现
- `kuiper-php8/rpc/src/ServiceLocator.php` — 服务定位器实现
- `kuiper-php8/rpc/src/Closable.php` — 关闭接口
- `kuiper-php8/rpc/src/transporter/Session.php` — 会话接口
- `kuiper-php8/rpc/src/transporter/SimpleSession.php` — HTTP 会话
- `kuiper-php8/rpc/src/transporter/TcpSession.php` — TCP 会话
- `kuiper-php8/rpc/src/transporter/PooledTransporter.php` — 连接池传输器
- `kuiper-php8/rpc/src/client/middleware/CircuitBreaker.php` — 断路器中间件（依赖 resilience）
- `kuiper-php8/rpc/src/client/middleware/Retry.php` — 重试中间件（依赖 resilience）
- `kuiper-php8/rpc/src/server/Service.php` — 服务实体
- `kuiper-php8/rpc/src/server/RpcServerResponseFactoryInterface.php` — 服务端响应工厂

### Tertiary (LOW confidence)

- `docs/ideas/rpc.md` — 架构设计文档（设计意图，可能存在实现细节偏差）
- `tests/rpc/` (kuiper-php8) — 部分测试存在，可作为模式参考
- `src/swoole/pool/*.php` (kuiper-v9) — 连接池基础设施，PooledTransporter 可复用

## Metadata

**Confidence breakdown:**
- Standard Stack: HIGH — 所有依赖已在 composer.json 中确认
- Architecture: HIGH — 有完整的 rpc.md 设计和参考实现
- Pitfalls: MEDIUM — resilience 模块缺失是关键风险，其他风险有明确规避方案

**研究日期:** 2026-03-28
**Valid until:** 60 days — RPC 设计文档稳定，参考实现成熟
