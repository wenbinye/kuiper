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
      }

      class RpcMethodInterface {
            +getTarget(): objet|string
            +getMethodName(): string
            +getArguments(): array
            +getResult(): array
      }
```