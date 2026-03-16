# Phase 7: 重构 rpc：Request，Response 消息模型不继承 http Message - Context

**Gathered:** 2026-03-16
**Status:** Ready for planning

<domain>
## Phase Boundary

将 RPC 消息模型（RpcRequest, RpcResponse, RpcServerRequest）从依赖 PSR-7 HTTP Message 改为独立实现的 RPC 消息接口。重构后不再继承 PSR-7 接口，专注于 RPC 场景的核心方法。

</domain>

<decisions>
## Implementation Decisions

### 接口设计
- **独立接口**：RpcRequestInterface 和 RpcResponseInterface 不再 extends RequestInterface/ResponseInterface
- 独立定义 RPC 相关方法，不依赖 PSR-7

### 向后兼容性
- **完全移除**：移除所有 PSR-7 依赖，不保留 getHttpRequest()/getHttpResponse() 方法
- 一次性重构，不做渐进式迁移

### 方法设计
- **精简为 RPC 核心**：RpcRequest 仅保留 RPC 特有方法
- 方法包括：getRpcMethod(), getService(), getParameters(), getAttributes(), withAttribute() 等
- 移除：getMethod(), getUri(), getHeaders(), getBody() 等 HTTP 相关方法

### 服务端消息
- **同时重构**：RpcServerRequest 与 RpcRequest 一起重构，保持设计一致性

### Claude's Discretion
- 具体的方法命名
- 属性设计
- 异常处理策略

</decisions>

<specifics>
## Specific Ideas

- 不继承 PSR-7 接口，专注于 RPC 场景
- 设计简洁的 RPC 消息接口

</specifics>

<code_context>
## Existing Code Insights

### Reusable Assets
- RpcMethodInterface: 已有的 RPC 方法接口，可以复用

### Integration Points
- Transporter 层：需要适配新的消息接口
- Server/Client: 创建消息的地方需要更新

### Established Patterns
- 当前的 RpcRequest/RpcResponse 包装模式
- withXxx() 不可变方法设计

</code_context>

<deferred>
## Deferred Ideas

无

</deferred>

---

*Phase: 07-rpc-request-response-http-message*
*Context gathered: 2026-03-16*
