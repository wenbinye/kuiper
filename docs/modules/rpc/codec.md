# 编解码

RPC 模块通过 Codec 层把 `RpcRequest` / `RpcResponse` 转换为传输层消息，
与具体 HTTP/TCP 传输解耦。

## 1. 接口

```php
interface RequestCodecInterface
{
    public function supports(string $protocol, string $serialization): bool;
    public function encodeRequest(RpcRequestInterface $request): TransportRequestInterface;
    public function decodeRequest(TransportRequestInterface $message): RpcRequestInterface;
}

interface ResponseCodecInterface
{
    public function supports(string $protocol, string $serialization): bool;
    public function encodeResponse(RpcResponseInterface $response): TransportResponseInterface;
    public function decodeResponse(TransportResponseInterface $message, ?RpcRequestInterface $request = null): RpcResponseInterface;
}
```

一个 Codec 通常同时实现两者。`CodecInterface` 是旧的合并接口，已标记为废弃。

## 2. 内置 Codec

| Codec | 协议 | 说明 |
|-------|------|------|
| `HttpJsonRpcCodec` | `http` | JSON-RPC 2.0 over HTTP |
| `TcpJsonRpcCodec` | `tcp` | JSON-RPC over TCP（不含分帧） |
| `LegacyHttpJsonRpcCodec` | `http` | 兼容 kuiper v0.8 客户端 |

### HttpJsonRpcCodec

请求：

```json
{"jsonrpc":"2.0","method":"demo.DemoService.hello","params":{"name":"Kuiper"},"id":1}
```

- `method` 格式：`{service}.{method}`
- service 本身可以包含点，如 `demo.DemoService.hello`，按最后一个点拆分
- `params` 支持对象（命名参数）或数组（位置参数）
- `id` 会被保存到 request attribute `jsonrpc.id`，响应原样回显

响应：

```json
{"jsonrpc":"2.0","result":["Hello, Kuiper!"],"id":1}
```

> v0.9 服务端默认把方法返回值包成单元素数组，客户端 `RpcExecutor` 通过
> `result[0]` 取值。

错误：

```json
{"jsonrpc":"2.0","error":{"code":-32602,"message":"..."},"id":1}
```

错误码来自 `JsonRpcServerException`；普通异常映射为 `-32603`。

### TcpJsonRpcCodec

- 只负责 JSON 内容，不负责 TCP 分帧
- 需要配合使用长度前缀或 EOF 的 TCP 传输器
- `SocketTcpTransporter` 使用 4 字节大端长度前缀

### LegacyHttpJsonRpcCodec

用于兼容 kuiper v0.8 客户端：

- 请求中的 `@extended` 会被保存到 `jsonrpc.extended`，响应原样回显
- 响应 `result` 直接输出方法返回值，不包一层数组
- `error.code` 使用业务异常 `getCode()`，没有业务码时回退 `-32603`

启用：

```php
'application' => [
    'rpc' => [
        'server' => [
            'codec' => 'v08',
        ],
    ],
],
```

## 3. CodecRegistry

```php
$registry = new CodecRegistry([
    new HttpJsonRpcCodec(),
    new TcpJsonRpcCodec(),
]);

$codec = $registry->getCodec('http', 'jsonrpc');
```

- `getCodec()` 返回同时实现请求/响应接口的 codec
- 找不到时抛 `CodecNotFoundException`
- 也保留 `getRequestCodec()` / `getResponseCodec()` 两个查询方法

## 4. 自定义 Codec

```php
class MyJsonRpcCodec extends HttpJsonRpcCodec
{
    public function decodeRequest(TransportRequestInterface $message): RpcRequestInterface
    {
        // 自定义请求解析
        return parent::decodeRequest($message);
    }

    public function encodeResponse(RpcResponseInterface $message): TransportResponseInterface
    {
        // 自定义响应格式
        return parent::encodeResponse($message);
    }
}

$registry = new CodecRegistry([new MyJsonRpcCodec()]);
```

如需替换服务端默认 Codec，可以覆盖 `CodecRegistry` Bean，或在
`RpcServerConfiguration` 的 `createCodecRegistry()` 中扩展。

## 5. 序列化方式

目前仅支持：

```text
protocol:     http / tcp
serialization: jsonrpc
```

`HttpJsonRpcCodec` 的 `supports()` 只在 `protocol=http` 且
`serialization=jsonrpc` 时返回 true；TCP 同理。

## 6. 错误映射

`AbstractJsonRpcCodec` 统一处理错误响应：

```php
$error = $message->getError();
$data['error'] = [
    'code' => $error instanceof JsonRpcServerException
        ? $error->getErrorCode()->value
        : JsonRpcErrorCode::INTERNAL_ERROR->value,
    'message' => $error->getMessage(),
];
```

`LegacyHttpJsonRpcCodec` 则优先使用业务异常自身的 `getCode()`。
