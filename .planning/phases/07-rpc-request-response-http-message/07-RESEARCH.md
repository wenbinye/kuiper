<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- **独立接口**: RpcRequestInterface 和 RpcResponseInterface 不再 extends RequestInterface/ResponseInterface
- **完全移除**: 移除所有 PSR-7 依赖，不保留 getHttpRequest()/getHttpResponse() 方法
- **一次性重构**: 不做渐进式迁移
- **精简为 RPC 核心**: RpcRequest 仅保留 RPC 特有方法
- **同时重构**: RpcServerRequest 与 RpcRequest 一起重构

### Claude's Discretion
- 具体的方法命名
- 属性设计
- 异常处理策略

### Deferred Ideas (OUT OF SCOPE)
无

</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| RPC-REFACTOR-01 | RpcRequestInterface 不再继承 PSR-7 RequestInterface | 独立接口设计，不依赖 PSR-7 |
| RPC-REFACTOR-02 | RpcResponseInterface 不再继承 PSR-7 ResponseInterface | 独立接口设计，不依赖 PSR-7 |
| RPC-REFACTOR-03 | RpcServerRequestInterface 同时重构 | 与 RpcRequest 一起重构 |
| RPC-REFACTOR-04 | 移除 getHttpRequest()/getHttpResponse() 方法 | 完全移除，不保留兼容方法 |
| RPC-REFACTOR-05 | Transporter 层适配新的消息接口 | AbstractTcpTransporter 需修改 |

</phase_requirements>

# Phase 7: 重构 RPC 消息模型不继承 HTTP Message - Research

**Researched:** 2026-03-16
**Domain:** PHP RPC 框架消息模型设计
**Confidence:** HIGH

## Summary

本阶段研究如何将 RPC 消息模型（RpcRequest, RpcResponse, RpcServerRequest）从依赖 PSR-7 HTTP Message 改为独立实现的 RPC 消息接口。当前实现中，RpcRequestInterface 继承自 `Psr\Http\Message\RequestInterface`，RpcResponseInterface 继承自 `Psr\Http\Message\ResponseInterface`，导致 RPC 消息携带了大量不必要的 HTTP 相关方法和依赖。

**主要发现:**
1. 当前实现确实继承 PSR-7 接口，需要完全重构
2. Transporter 层使用 `getUri()` 和 `getBody()` 方法，需要重新设计
3. 中间件 ServiceDiscovery 和 NamespaceAsHost 依赖 `getUri()`，需要适配
4. Endpoint 类已有 `fromUri()` 方法，可用于提取 URI 信息

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| PHP | 8.1+ | 运行环境 | 项目要求 |
| psr/http-message | ^2.0 | PSR-7 接口定义 | 当前依赖，但将移除 |

### Supporting
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| guzzlehttp/psr7 | ^2.8 | PSR-7 实现 | Transporter 层仍需用于创建响应 |
| slim/psr7 | ^1.7 | PSR-7 实现 | Transporter 层仍需用于创建响应 |

### 需要移除的依赖
- `RpcRequestInterface extends RequestInterface` - 移除继承
- `RpcResponseInterface extends ResponseInterface` - 移除继承
- 移除 `getHttpRequest()` 和 `getHttpResponse()` 方法

## Architecture Patterns

### 当前项目结构
```
src/rpc/
├── message/
│   ├── RpcRequest.php           # 实现 RpcRequestInterface
│   ├── RpcResponse.php          # 实现 RpcResponseInterface
│   ├── RpcServerRequest.php     # 实现 RpcServerRequestInterface
│   ├── RpcRequestInterface.php  # extends RequestInterface
│   ├── RpcResponseInterface.php # extends ResponseInterface
│   ├── RpcServerRequestInterface.php
│   ├── RpcMethod.php            # RPC 方法元信息
│   └── RpcMethodInterface.php
├── client/
│   ├── RpcClient.php            # 使用 RpcRequestInterface
│   ├── middleware/
│   │   ├── ServiceDiscovery.php  # 使用 getUri()
│   │   └── NamespaceAsHost.php  # 使用 getUri()
├── transporter/
│   ├── AbstractTcpTransporter.php # 使用 getUri(), getBody()
│   └── Endpoint.php               # 从 URI 提取端点信息
└── middleware/
    └── MiddlewareInterface.php    # 使用 RpcRequestInterface/RpcResponseInterface
```

### 推荐的接口设计

#### RpcRequestInterface 新设计
```php
interface RpcRequestInterface
{
    // RPC 核心方法（保留）
    public function getRpcMethod(): RpcMethodInterface;
    public function withRpcMethod(RpcMethodInterface $rpcMethod): static;

    // 属性方法（保留）
    public function getAttributes(): array;
    public function getAttribute(string $name, mixed $default = null): mixed;
    public function withAttribute(string $name, mixed $value): static;

    // 新增：服务定位器（从 RPC 方法提取）
    public function getServiceLocator(): ServiceLocatorInterface;

    // 新增：请求参数（从 RPC 方法提取）
    public function getParameters(): array;
}
```

#### RpcResponseInterface 新设计
```php
interface RpcResponseInterface
{
    // RPC 响应方法
    public function getRequest(): RpcRequestInterface;
    public function getResult(): array;
    public function getError(): ?\Throwable;

    // 新增：序列化相关
    public function getBody(): string;
    public function withBody(string $body): static;
    public function withResult(array $result): static;
}
```

### 反模式避免
- **避免**: 保留 PSR-7 方法（如 getMethod(), getHeaders()）仅用于兼容
- **避免**: 创建适配器类来桥接旧接口和新接口
- **避免**: 在 RpcRequest 中保留 UriInterface 引用

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| URI 解析 | 自己实现 URI 解析 | Endpoint::fromString() | 已有完整实现 |
| 序列化 | 自己实现 JSON 序列化 | json_encode/json_decode | PHP 内置 |
| 响应创建 | 自己实现 Response 创建 | 使用 responseFactory | Transporter 需要 |

**关键洞察**: Endpoint 类已经有 `fromUri()` 和 `fromString()` 方法，可以直接从 URI 字符串或 Psr\Http\Message\UriInterface 创建 Endpoint。重构时可以：

1. 让 RpcRequest 提供 `getEndpoint(): Endpoint` 方法
2. 或者让 RpcRequest 直接存储 endpoint 信息
3. Transporter 从 RpcRequest 获取 Endpoint 而不是从 URI

## Common Pitfalls

### Pitfall 1: 中间件使用 PSR-7 方法
**What goes wrong:** ServiceDiscovery 和 NamespaceAsHost 中间件直接使用 `$request->getUri()`，重构后方法不存在

**Why it happens:** 这些中间件依赖 HTTP URI 来获取服务地址

**How to avoid:**
- 为 RpcRequest 添加 `getEndpoint(): ?Endpoint` 方法
- 或者在 RpcRequest 中存储 endpoint 信息
- 中间件通过 `withEndpoint(Endpoint $endpoint)` 修改请求

**Warning signs:**
```php
// 当前代码
$host = $request->getUri()->getHost();
$request->withUri($request->getUri()->withHost($endpoint->getHost()))

// 重构后应为
$host = $request->getEndpoint()?->getHost();
$request->withEndpoint($request->getEndpoint()->withHost($endpoint->getHost()))
```

### Pitfall 2: Transporter 依赖 PSR-7 方法
**What goes wrong:** AbstractTcpTransporter 使用 `$request->getUri()` 和 `$request->getBody()`

**How to avoid:**
- 在 RpcRequest 中添加 `getServiceEndpoint(): ?Endpoint` 方法
- 添加 `serialize(): string` 方法用于序列化请求体
- 或者在 RpcRequest 中存储序列化后的数据

### Pitfall 3: 测试需要大幅修改
**What goes wrong:** 现有测试基于 PSR-7 接口编写

**How to avoid:**
- 创建新的测试 fixture（如 RpcRequestFactory）使用新的接口
- 保持测试的 RPC 语义，移除 HTTP 相关断言

## Code Examples

### 当前实现（需要重构）

#### RpcRequest.php 关键部分
```php
// 当前：继承 PSR-7 接口
class RpcRequest implements RpcRequestInterface
{
    public function __construct(
        private RequestInterface $httpRequest,  // PSR-7 请求
        private RpcMethodInterface $rpcMethod,
        private array $attributes = [],
    ) {}

    // 委托给 PSR-7 的方法（需要移除）
    public function getMethod(): string {
        return $this->httpRequest->getMethod();
    }
    public function getUri(): UriInterface {
        return $this->httpRequest->getUri();
    }
    public function getHeaders(): array {
        return $this->httpRequest->getHeaders();
    }
    public function getBody(): StreamInterface {
        return $this->httpRequest->getBody();
    }
}
```

#### AbstractTcpTransporter.php 使用
```php
// 当前：使用 PSR-7 方法
public function createSession(RequestInterface $request): SessionInterface
{
    $endpoint = Endpoint::fromUri($request->getUri());  // 需要修改
    $this->open($endpoint->getPort() > 0 ? $endpoint : null);
    $this->doSend((string) $request->getBody());  // 需要修改

    return new TcpSession($this);
}
```

### 重构后（目标）

#### 新的 RpcRequest 实现
```php
class RpcRequest implements RpcRequestInterface
{
    private ?Endpoint $endpoint = null;

    public function __construct(
        private RpcMethodInterface $rpcMethod,
        private array $attributes = [],
        private array $parameters = [],
    ) {
        // 从 rpcMethod 提取 parameters
        $this->parameters = $rpcMethod->getArguments();
    }

    public function getRpcMethod(): RpcMethodInterface
    {
        return $this->rpcMethod;
    }

    public function getServiceLocator(): ServiceLocatorInterface
    {
        return $this->rpcMethod->getServiceLocator();
    }

    public function getParameters(): array
    {
        return $this->parameters;
    }

    // 新增：Endpoint 访问
    public function getEndpoint(): ?Endpoint
    {
        return $this->endpoint;
    }

    public function withEndpoint(Endpoint $endpoint): static
    {
        $new = clone $this;
        $new->endpoint = $endpoint;
        return $new;
    }

    // 替代 getBody()
    public function serialize(): string
    {
        return json_encode([
            'service' => (string) $this->getServiceLocator(),
            'method' => $this->rpcMethod->getMethodName(),
            'params' => $this->parameters,
        ]);
    }
}
```

#### Transporter 适配
```php
public function createSession(RpcRequestInterface $request): SessionInterface
{
    // 新：直接从 RpcRequest 获取 endpoint
    $endpoint = $request->getEndpoint()
        ?? Endpoint::fromString($request->getServiceLocator()->getEndpoint() ?? '');

    $this->open($endpoint->getPort() > 0 ? $endpoint : null);
    $this->doSend($request->serialize());  // 使用 serialize()

    return new TcpSession($this);
}
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| RpcRequest extends RequestInterface | 独立接口设计 | 本次重构 | 移除 HTTP 依赖 |
| getHttpRequest() 保留兼容 | 完全移除 | 本次重构 | 破坏性变更 |
| 通过 URI 获取服务地址 | 通过 ServiceLocator 获取 | 本次重构 | 更清晰的 RPC 语义 |

**已废弃/需要移除:**
- `RpcRequestInterface extends RequestInterface` - 移除继承
- `RpcResponseInterface extends ResponseInterface` - 移除继承
- `getHttpRequest()` 方法 - 完全移除
- `getHttpResponse()` 方法 - 完全移除
- `getMethod()`, `getUri()`, `getHeaders()`, `getBody()` 等 HTTP 方法 - 从接口中移除

## Open Questions

1. **序列化格式**
   - What we know: 当前使用 GuzzleHttp\Psr7\Request 作为 HTTP 消息载体
   - What's unclear: RPC 消息的序列化格式是 JSON 还是其他？是否需要保持向后兼容？
   - Recommendation: 继续使用 JSON，与现有格式兼容

2. **Endpoint 存储位置**
   - What we know: ServiceDiscovery 和 NamespaceAsHost 需要修改 URI
   - What's unclear: Endpoint 应该存储在 RpcRequest 中还是通过 Attribute 管理？
   - Recommendation: 在 RpcRequest 中添加 `$endpoint` 属性，通过 `withEndpoint()` 修改

3. **测试策略**
   - What we know: 现有测试基于 PSR-7 接口
   - What's unclear: 是否需要为新的 RpcRequest/RpcResponse 创建单元测试？
   - Recommendation: 创建新测试，修改现有测试

## Validation Architecture

> Skip this section entirely if workflow.nyquist_validation is explicitly set to false in .planning/config.json. If the key is absent, treat as enabled.

### Test Framework
| Property | Value |
|----------|-------|
| Framework | PHPUnit |
| Config file | phpunit.xml |
| Quick run command | `./vendor/bin/phpunit --filter RpcRequest --testdox` |
| Full suite command | `./vendor/bin/phpunit` |

### Phase Requirements → Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| RPC-REFACTOR-01 | RpcRequestInterface 不继承 PSR-7 | 单元测试 | `./vendor/bin/phpunit tests/rpc/message/RpcRequestTest.php` | 需要创建 |
| RPC-REFACTOR-02 | RpcResponseInterface 不继承 PSR-7 | 单元测试 | `./vendor/bin/phpunit tests/rpc/message/RpcResponseTest.php` | 需要创建 |
| RPC-REFACTOR-03 | RpcServerRequest 同时重构 | 单元测试 | `./vendor/bin/phpunit tests/rpc/message/RpcServerRequestTest.php` | 需要创建 |
| RPC-REFACTOR-04 | 移除 getHttpRequest/getHttpResponse | 回归测试 | `./vendor/bin/phpunit tests/rpc/` | 修改现有 |
| RPC-REFACTOR-05 | Transporter 适配 | 集成测试 | `./vendor/bin/phpunit tests/rpc/transporter/` | 修改现有 |

### Sampling Rate
- **Per task commit:** `./vendor/bin/phpunit --filter RpcRequest --testdox`
- **Per wave merge:** `./vendor/bin/phpunit`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/rpc/message/RpcRequestTest.php` — 覆盖 RpcRequest 核心方法
- [ ] `tests/rpc/message/RpcResponseTest.php` — 覆盖 RpcResponse 核心方法
- [ ] `tests/rpc/message/RpcServerRequestTest.php` — 覆盖 RpcServerRequest 特有方法
- [ ] 修改 `tests/rpc/fixtures/RpcRequestFactory.php` — 使用新接口
- [ ] 修改 `tests/rpc/fixtures/RpcResponseFactory.php` — 使用新接口

## Sources

### Primary (HIGH confidence)
- 当前代码实现: `src/rpc/message/RpcRequest.php`, `src/rpc/message/RpcResponse.php`, `src/rpc/message/RpcServerRequest.php`
- PSR-7 接口定义: `psr/http-message` ^2.0
- 项目文档: `CLAUDE.md`

### Secondary (MEDIUM confidence)
- Transporter 实现: `src/rpc/transporter/AbstractTcpTransporter.php`
- 中间件实现: `src/rpc/client/middleware/ServiceDiscovery.php`, `src/rpc/client/middleware/NamespaceAsHost.php`

### Tertiary (LOW confidence)
- N/A

## Metadata

**Confidence breakdown:**
- 标准栈: HIGH - 项目已有完整 RPC 实现
- 架构: HIGH - 接口设计清晰，重构方案明确
- 陷阱: MEDIUM - 需要处理多个依赖 PSR-7 方法的文件

**Research date:** 2026-03-16
**Valid until:** 2026-04-16
