# 07-03 总结：Transporter 实现 + Codec 层

## 完成内容

### Transporter 实现

1. **GuzzleHttpTransporter** (`src/rpc/transporter/GuzzleHttpTransporter.php`)
   - 基于 Guzzle `ClientInterface` 实现 HTTP 传输
   - `send()` 方法：构建 GuzzleHttp\Psr7\Request，调用 httpClient->send()
   - 处理 `ConnectException` → `ConnectionException`
   - 处理 `RequestException`：有响应时返回 HttpTransportResponse，否则抛出异常
   - `sendDirect()` 方法：委托给 `send()`

2. **SocketTcpTransporter** (`src/rpc/transporter/SocketTcpTransporter.php`)
   - 原生 `socket_*` 函数实现 TCP 传输
   - 4 字节 big-endian 长度前缀协议：`pack('N', strlen($content)) . $content`
   - `send()`：首次调用时建立连接，后续复用 socket
   - `sendDirect()`：使用已建立的 socket 连接发送
   - `recvResponse()`：先读 4 字节长度，再循环读取完整响应体
   - 支持配置 `connectTimeout` 和 `receiveTimeout`

3. **PooledTransporter** (`src/rpc/transporter/PooledTransporter.php`)
   - 包装 `PoolInterface` + `TransporterInterface` 委托
   - `send()`：从池中获取连接 → 调用 `sendDirect()` → 释放连接
   - 异常时确保连接正确释放
   - `sendDirect()`：委托给底层 transporter

4. **PooledSession** (`src/rpc/transporter/PooledSession.php`)
   - 实现 `TransportResponseInterface`
   - `send()`：调用 `transporter->sendDirect()`，自动释放连接
   - `getResponse()`：获取响应结果

5. **TransporterInterface 更新** (`src/rpc/transporter/TransporterInterface.php`)
   - 新增 `sendDirect(mixed $connection, TransportRequestInterface $request)` 方法
   - 供连接池复用已建立的连接

### Codec 层实现

1. **CodecInterface** (`src/rpc/codec/CodecInterface.php`)
   - `supports(protocol, serialization)`：判断是否支持该协议组合
   - `encode()`：双向编码（请求/响应）
   - `decode()`：双向解码，支持可选 `RpcRequestInterface` 上下文

2. **AbstractJsonRpcCodec** (`src/rpc/codec/AbstractJsonRpcCodec.php`)
   - 共享 JSON-RPC 2.0 逻辑
   - `buildJsonRpcData()`：构建标准 JSON-RPC 请求格式
   - `parseJsonRpcResponse()`：解析 JSON-RPC 响应，处理 error 和 result

3. **HttpJsonRpcCodec** (`src/rpc/codec/HttpJsonRpcCodec.php`)
   - `supports('http', 'jsonrpc')`
   - `encode()`：构建 `HttpTransportRequest`，POST 方法，Content-Type: application/json
   - `decode()`：解析 `HttpTransportRequest` → RpcRequest，或 `HttpTransportResponse` → RpcResponse
   - `parseJsonRpcRequest()`：解析 JSON-RPC 请求，构建 RpcRequest

4. **TcpJsonRpcCodec** (`src/rpc/codec/TcpJsonRpcCodec.php`)
   - `supports('tcp', 'jsonrpc')`
   - `encode()`：构建 `TcpTransportRequest` 或 `TcpTransportResponse`
   - `decode()`：解析 `TcpTransportRequest` → RpcRequest，或 `TcpTransportResponse` → RpcResponse

5. **CodecRegistry** (`src/rpc/codec/CodecRegistry.php`)
   - `register()`：注册 Codec
   - `get()`：遍历查找第一个匹配的 Codec

### 单元测试

| 测试文件 | 测试数 | 状态 |
|---------|-------|------|
| `tests/rpc/transporter/GuzzleHttpTransporterTest.php` | 5 | OK |
| `tests/rpc/transporter/SocketTcpTransporterTest.php` | 3 | OK |
| `tests/rpc/transporter/PooledTransporterTest.php` | 3 | OK |
| `tests/rpc/codec/HttpJsonRpcCodecTest.php` | 9 | OK |
| `tests/rpc/codec/TcpJsonRpcCodecTest.php` | 7 | OK |
| `tests/rpc/codec/CodecRegistryTest.php` | 4 | OK |

**总计：31 tests, 80 assertions, 全部通过**

## 关键设计决策

1. **ServiceLocatorImpl 参数**：构造函数为 `(name, namespace, version)`，name 是完整服务名，namespace 是命名空间前缀
2. **方法名解析**：使用 `strrpos` 取最后一个 `.` 前的部分作为 namespace，最后一段作为方法名
3. **连接池复用**：`sendDirect()` 方法使 PooledTransporter 可在已有连接上发送请求
4. **Codec 双向编解码**：encode/decode 方法均处理请求和响应两个方向

## 文件清单

```
src/rpc/transporter/GuzzleHttpTransporter.php     (新增)
src/rpc/transporter/SocketTcpTransporter.php      (新增)
src/rpc/transporter/PooledTransporter.php          (新增)
src/rpc/transporter/PooledSession.php              (新增)
src/rpc/transporter/TransporterInterface.php      (修改：新增 sendDirect)
src/rpc/codec/CodecInterface.php                  (修改：decode 新增 request 参数)
src/rpc/codec/AbstractJsonRpcCodec.php             (新增)
src/rpc/codec/HttpJsonRpcCodec.php                (新增)
src/rpc/codec/TcpJsonRpcCodec.php                 (新增)
src/rpc/codec/CodecRegistry.php                   (修改：移除 readonly)
tests/rpc/transporter/GuzzleHttpTransporterTest.php (新增)
tests/rpc/transporter/SocketTcpTransporterTest.php  (新增)
tests/rpc/transporter/PooledTransporterTest.php    (新增)
tests/rpc/codec/HttpJsonRpcCodecTest.php           (新增)
tests/rpc/codec/TcpJsonRpcCodecTest.php            (新增)
tests/rpc/codec/CodecRegistryTest.php              (新增)
```
