# RPC 实体关系设计

本文档描述 RPC 模块中各个实体之间的职责和交互关系，帮助开发者理解客户端、服务端和消息实体的设计。

## 概述

RPC 框架包含三大类实体：

1. **客户端实体**：负责发起 RPC 调用
2. **服务端实体**：负责处理 RPC 请求
3. **消息实体**：承载调用信息和响应数据

## 客户端实体关系

### 实体概览

客户端涉及以下核心实体：

| 实体 | 职责 |
|------|------|
| `RpcClient` | 核心客户端类，持有 Transporter 处理请求 |
| `Proxy` | 动态代理类，根据接口生成，持有 Transporter 发送请求 |
| `ProxyGenerator` | 代理生成器，创建代理实例 |
| `Transporter` | 传输层接口，负责底层通信 |
| `Session` | 会话接口，处理单个请求的编码/解码 |
| `CodecRegistry` | 编解码器注册表，根据 Request 选择 Codec |
| `Endpoint` | 服务端点（host:port） |
| `ServiceLocator` | 服务定位器，定位服务 |

### 实体关系图

```mermaid
classDiagram
    class RpcClient {
        -TransporterInterface transporter
        -RpcResponseFactoryInterface responseFactory
        +handle(RpcRequestInterface): RpcResponseInterface
    }

    class Proxy {
        -TransporterInterface transporter
        -ServiceLocatorInterface serviceLocator
        +call(string method, array args): mixed
    }

    class TransporterInterface {
        <<interface>>
        +createSession(RpcRequestInterface): SessionInterface
    }

    class SessionInterface {
        <<interface>>
        +send(string data): void
        +recv(): ResponseInterface
    }

    class CodecRegistry {
        -array codecs
        +getCodec(RpcRequestInterface): RpcEncoder
    }

    class Endpoint {
        -string protocol
        -string host
        -int port
        +getAddress(): string
    }

    class ServiceLocatorInterface {
        <<interface>>
        +getName(): string
        +getNamespace(): string
        +getVersion(): string
    }

    RpcClient --> TransporterInterface
    Proxy --> TransporterInterface
    Proxy --> ServiceLocatorInterface
    TransporterInterface --> SessionInterface
    TransporterInterface --> CodecRegistry
    SessionInterface --> Endpoint
    Proxy --> Endpoint
```

### 调用流程

```
┌─────────────────────────────────────────────────────────────────────┐
│                         客户端调用流程                                │
├─────────────────────────────────────────────────────────────────────┤
│                                                                     │
│   1. 客户端调用 Proxy 方法                                          │
│              ↓                                                      │
│   2. Proxy 通过 Transporter 创建 Session                             │
│              ↓                                                      │
│   3. Transporter 从 CodecRegistry 获取合适的 Codec                  │
│              ↓                                                      │
│   4. Session 使用 Codec 编码请求                                     │
│              ↓                                                      │
│   5. 发送请求到 Endpoint                                           │
│              ↓                                                      │
│   6. 接收响应并解码                                                 │
│              ↓                                                      │
│   7. 返回结果                                                       │
│                                                                     │
└─────────────────────────────────────────────────────────────────────┘
```

### 关键关系说明

- **Proxy 持有 Transporter**：代理类直接持有 Transporter 实例发送请求，这是最直接的调用方式
- **Transporter 持有 CodecRegistry**：Transporter 持有 CodecRegistry，根据 Request 选择 Codec 进行编码/解码
- **Session 持有 Codec**：Session 持有 Encoder/Decoder，处理单个请求的编解码
- **ServiceLocator 持有 Endpoint 信息**：每个服务有一个 Endpoint（host:port），ServiceLocator 持有 Endpoint 信息

## 服务端实体关系

### 实体概览

服务端涉及以下核心实体：

| 实体 | 职责 |
|------|------|
| `RpcServer` | RPC 服务器，持有 RequestHandler |
| `RequestHandler` | 请求处理器，处理请求并调用服务实现 |
| `ServiceLocator` | 服务定位器，解析服务名到具体实现类 |
| `Service` | 服务注册信息 |
| `ServiceRegistry` | 服务注册表 |
| `Codec` | 编解码器 |

### 实体关系图

```mermaid
classDiagram
    class RpcServer {
        -RequestHandler requestHandler
        +handle(RpcRequestInterface): RpcResponseInterface
    }

    class RequestHandler {
        -ServiceLocatorInterface serviceLocator
        -array codecs
        +handle(RpcRequestInterface): RpcResponseInterface
    }

    class ServiceLocatorInterface {
        <<interface>>
        +getName(): string
    }

    class ServiceRegistry {
        -array services
        +register(ServiceLocatorInterface, object): void
        +resolve(ServiceLocatorInterface): object
    }

    class Codec {
        <<interface>>
        +encode(RpcRequestInterface): string
        +decode(string, RpcResponseInterface): RpcResponseInterface
    }

    RpcServer --> RequestHandler
    RequestHandler --> ServiceLocatorInterface
    RequestHandler --> Codec
    ServiceLocatorInterface --> ServiceRegistry
```

### 请求处理流程

```
┌─────────────────────────────────────────────────────────────────────┐
│                        服务端请求处理流程                             │
├─────────────────────────────────────────────────────────────────────┤
│                                                                     │
│   1. 服务器接收请求                                                 │
│              ↓                                                      │
│   2. RequestHandler 解析请求                                        │
│              ↓                                                      │
│   3. 通过 ServiceLocator 定位服务                                   │
│              ↓                                                      │
│   4. 使用 Codec 解码请求                                            │
│              ↓                                                      │
│   5. 调用服务方法                                                   │
│              ↓                                                      │
│   6. 使用 Codec 编码响应                                            │
│              ↓                                                      │
│   7. 返回响应                                                       │
│                                                                     │
└─────────────────────────────────────────────────────────────────────┘
```

### 关键关系说明

- **RpcServer 持有 RequestHandler**：RpcServer 持有 RequestHandler，RequestHandler 处理请求并调用服务实现
- **ServiceLocator 解析服务**：ServiceLocator 解析服务名到具体实现类，Handler 根据方法名调用
- **RequestHandler 持有 Codec**：服务端同样需要 Codec 来编解码请求响应

## 消息实体关系

### 实体概览

消息实体承载调用信息和响应数据：

| 实体 | 职责 |
|------|------|
| `RpcRequest` | RPC 请求，持有 RpcMethod、Endpoint、ServiceLocator、Attributes |
| `RpcResponse` | RPC 响应，持有结果或异常 |
| `RpcMethod` | RPC 方法信息，持有方法名、目标对象、参数 |
| `Endpoint` | 服务端点 |
| `ServiceLocator` | 服务定位器 |

### 实体关系图

```mermaid
classDiagram
    class RpcRequestInterface {
        <<interface>>
        +getRpcMethod(): RpcMethodInterface
        +getEndpoint(): ?Endpoint
        +getServiceLocator(): ServiceLocatorInterface
        +getAttributes(): array
    }

    class RpcResponseInterface {
        <<interface>>
        +getRequest(): RpcRequestInterface
        +getResult(): array
        +getError(): ?Throwable
    }

    class RpcMethodInterface {
        <<interface>>
        +getTarget(): object|string
        +getTargetClass(): string
        +getServiceLocator(): ServiceLocatorInterface
        +getMethodName(): string
        +getArguments(): array
    }

    class Endpoint {
        -string protocol
        -string host
        -int port
    }

    class ServiceLocatorInterface {
        <<interface>>
        +getName(): string
        +getNamespace(): string
        +getVersion(): string
    }

    RpcRequestInterface --> RpcMethodInterface
    RpcRequestInterface --> Endpoint
    RpcRequestInterface --> ServiceLocatorInterface
    RpcResponseInterface --> RpcRequestInterface
    RpcMethodInterface --> ServiceLocatorInterface
```

### 消息实体职责

#### RpcMethod

`RpcMethod` 持有方法信息：
- `getTarget()`: 获取调用目标对象或类名
- `getTargetClass()`: 获取目标类名
- `getServiceLocator()`: 获取服务定位器
- `getMethodName()`: 获取方法名
- `getArguments()`: 获取调用参数

#### RpcRequest

`RpcRequest` 持有：
- `RpcMethod`: 方法信息
- `Endpoint`: 目标服务端点
- `ServiceLocator`: 服务定位器
- `Attributes`: 请求属性（用于传递扩展信息）

#### RpcResponse

`RpcResponse` 持有：
- `Result`: 调用结果
- `Error`: 错误信息（如果有）
- `Request`: 原始请求对象
- `Metadata`: 元数据（用于传递扩展信息）

## 与用户决策对照

以下设计决策已锁定并反映在实体关系中：

| 决策 | 实现 |
|------|------|
| Proxy 持有 Transporter | Proxy 类直接持有 TransporterInterface 实例 |
| ServiceLocator 持有 Endpoint | RpcRequest 持有 ServiceLocator 和 Endpoint |
| Transporter 持有 Registry | Transporter 持有 CodecRegistry |
| Session 持有 Codec | SessionInterface 实现类持有 Encoder/Decoder |
| RpcMethod 持有方法信息 | RpcMethodInterface 定义完整方法元数据 |
| Response 持有 Metadata | RpcResponseInterface 支持扩展属性 |

## 扩展信息传递

在 HTTP 和 TCP 协议中，扩展信息（如 OpenTelemetry trace、用户自定义元数据）的传递方式不同：

### HTTP 协议

通过 `X-Rpc-` 前缀的 HTTP Header 传递：
- `X-Rpc-Trace-Id`: Trace ID
- `X-Rpc-Trace-Span-Id`: Span ID
- `X-Rpc-Custom-*`: 自定义元数据

### TCP 协议

通过包装 header 格式传递：
```json
{
  "header": {
    "headers": {"key": "value"},
    "trace": {"traceId": "xxx", "spanId": "yyy"},
    "custom": {}
  },
  "body": "{\"jsonrpc\":\"2.0\",...}"
}
```

## 相关文档

- [客户端使用](./client.md) - RPC 客户端的详细使用指南
- [传输器](./transporters.md) - 各种传输器的配置和使用
- [中间件](./middleware.md) - 中间件的使用和自定义
