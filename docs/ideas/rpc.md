## class diagram
```mermaid
classDiagram
      class CodecInterface {
          <<interface>>
          +encode(RpcRequestInterface): TransportRequestInterface
          +decode(TransportResponseInterface, RpcResponseInterface): RpcResponseInterface
      }
      CodecInterface <|.. HttpJsonrpcCodec
      CodecInterface <|.. TcpJsonrpcCodec
```

```mermaid
classDiagram
    class TransportRequestInterface {
          <<interface>>
          +getContent(): string
          +getMetadata(): array
    }
    class TransportResponseInterface {
          <<interface>>
          +getContent(): string
          +getMetadata(): array
    }

    HttpTransportRequest ..|> TransportRequestInterface
    HttpTransportResponse ..|> TransportResponseInterface
    TcpTransportRequest ..|> TransportRequestInterface
    TcpTransportResponse ..|> TransportResponseInterface
```

```mermaid
classDiagram
    class TransporterInterface {
          <<interface>>
          +send(TransportRequestInterface): TransportResponseInterface
    }
    TransporterInterface <|.. SocketTcpTransporter
    TransporterInterface <|.. SwooleTcpTransporter
    TransporterInterface <|.. GuzzleHttpTransporter
```

```mermaid
classDiagram
      class Proxy {

      }

      class RpcExecutorFactoryInterface {
            <<interface>>
            +call(object $proxy, string $method, array $args): array
      }

      Proxy ..> RpcRequestFactoryInterface
      RpcExecutorFactoryInterface ..> RpcRequestFactoryInterface
      Proxy ..> RpcExecutor
      RpcExecutor ..> TransporterInterface
      RpcExecutor ..> CodecInterface
```

```mermaid
classDiagram

      class RpcRequestInterface {
            <<interface>>
            +getRpcMethod(): RpcMethodInterface
            +getMetadata(): RpcMetadata
      }

      class RpcMethodInterface {
            <<interface>>
            +getTarget(): objet|string
            +getMethodName(): string
            +getArguments(): array
            +getResult(): array
      }

      class RpcMetadata {
            +ns: string
            +service: string
            +version: string
            +serialization: string
            +protocol: string
            +endpoint: string
      }
      
      class RpcResponseInterface {
            +getResult(): array
      }
      class RpcRequestHandlerInterface {
            <<interface>>
            +handle(RpcRequestInterface): RpcResponseInterface
      }
```

## 元信息配置

使用类似 Dubbo 3.0 + Triple 协议（Java/Go 生态）的核心元信息模型（官方标准）

Dubbo 3.0 使用 **Interface + Version + Group** 作为服务唯一标识的三元组 ：

```php
[
    'application' => [
        'rpc' => [
            'default' => [
                'protocol' => 'http',
                'services' => [
                    'OrderService' => [
                        'service' => 'order.OrderService',
                        'version' => '2.1.0',
                        'serialization' => 'jsonrpc',
                        'group' => 'stable'
                    ]
                ]
            ]
        ]
    ]
]
```

## Service Stub

```php
#[RpcClient(ns:'default', service: 'order.OrderService', version: '2.1.0')]
interface OrderService
{

}
```
