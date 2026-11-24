# RPC 客户端

Kuiper RPC 客户端使用「接口 + `#[RpcClient]` + 容器代理」的方式调用远程服务。

## 1. 定义接口

```php
<?php
declare(strict_types=1);

namespace App\rpc;

use kuiper\rpc\attribute\RpcClient;

#[RpcClient(ns: 'demo', service: 'demo.DemoService', version: '1.0')]
interface DemoService
{
    public function hello(string $name): string;

    public function add(int $a, int $b): int;

    /**
     * @return Order[]
     */
    public function listOrders(string $userId): array;
}
```

`#[RpcClient]` 参数：

| 参数 | 默认值 | 说明 |
|------|--------|------|
| `ns` | `''` | 服务命名空间 |
| `service` | `''` | 服务名，建议显式设置 |
| `version` | `''` | 服务版本 |
| `serialization` | `'jsonrpc'` | 序列化方式，目前只使用 JSON-RPC |
| `name` | `null` | 组件别名（DI 用） |

> 该接口必须放在 `component_scan` 扫描的命名空间下，`RpcClientConfiguration` 会为它生成代理定义。

## 2. 容器配置

```php
<?php
// src/container.php
return [
    'component_scan' => [
        'App\\rpc',
    ],
    'configuration' => [
        \kuiper\serializer\SerializerConfiguration::class,
        \kuiper\reflection\ReflectionConfiguration::class,
        \kuiper\rpc\RpcClientConfiguration::class,
    ],
];
```

`RpcClientConfiguration` 已经依赖 `SerializerConfiguration` 和 `ReflectionConfiguration`，显式列出只是为了说明依赖关系。

## 3. 配置服务地址

```php
<?php
// src/config.php
return [
    'application' => [
        'rpc' => [
            'default' => [
                'protocol' => 'http',
                'serialization' => 'jsonrpc',
                'host' => '127.0.0.1',
                'port' => 8080,
                'path' => '/rpc',
                'tls' => false,
            ],
            'services' => [
                [
                    'ns' => 'demo',
                    'service' => 'demo.DemoService',
                    'version' => '1.0',
                    'host' => '10.0.0.10',
                    'port' => 8080,
                    'path' => '/rpc',
                ],
            ],
        ],
    ],
];
```

配置优先级：

```text
环境变量 > application.rpc.services 匹配项 > application.rpc.default
```

`services` 匹配规则：

- `ns` 和 `service` 必须与 `#[RpcClient]` 一致
- `version` 非空时精确匹配
- `version` 为空时作为通配，但精确版本优先

最终 endpoint：

```text
{scheme}://{host}:{port}{path}
```

`scheme` 由 `tls=true` 或端口 `443` 决定。

### 环境变量覆盖

格式：

```text
RPC_{NS}_{SERVICE}__{KEY}
```

其中 `ns`、`service` 转大写，`.` 和 `\` 替换为 `_`。

例如：

```bash
# ns=demo, service=DemoService
export RPC_DEMO_DEMOSERVICE__HOST=10.0.0.10
export RPC_DEMO_DEMOSERVICE__PORT=8080

# ns=demo, service=demo.DemoService
export RPC_DEMO_DEMO_DEMOSERVICE__HOST=10.0.0.10
```

支持的 KEY：`protocol`、`host`、`port`、`path`、`tls`、`serialization` 等。

## 4. 注入代理

```php
class OrderApplication
{
    public function __construct(
        private readonly DemoService $demoService,
    ) {
    }

    public function run(): string
    {
        return $this->demoService->hello('Kuiper');
    }
}
```

容器中 `DemoService::class` 实际是动态生成的代理类：

```text
\kuiper\rpc\client\generated\DemoServiceProxy
```

代理由 `ProxyGenerator` 使用 `laminas/laminas-code` 生成，并通过 `eval()` 加载。目标必须是 **interface**。

## 5. 请求执行流程

```text
代理方法
  → RpcExecutorFactory::createExecutor()
  → RpcRequestFactory::createRequest()
  → RpcExecutor::execute()
  → MiddlewareStack
  → DefaultRpcRequestHandler
  → Codec.encodeRequest()
  → Transporter.send()
  → Codec.decodeResponse()
  → 返回值反序列化
```

## 6. DTO 序列化

### 请求参数

标量、`null`、数组直接透传；对象参数由 `Serializer::normalize()` 转成数组：

```php
public function createOrder(CreateOrder $order): int;
```

发送的 JSON-RPC `params` 中 `order` 会变成普通数组。

### 返回值

`RpcExecutor` 根据接口方法的返回类型和 PHPDoc 反序列化：

```php
public function findOrder(string $id): Order;          // DTO
/** @return Order[] */
public function listOrders(string $userId): array;      // DTO 数组
public function count(): int;                           // 标量
public function delete(string $id): void;               // void → null
```

支持：

- 标量、`null`
- 类类型（`Serializer::denormalize`）
- 数组元素类型（`Order[]`、`int[]`）
- 可空类型、联合类型（按顺序尝试）

## 7. 错误处理

| 异常 | 场景 |
|------|------|
| `kuiper\rpc\exception\RpcResponseException` | JSON-RPC 返回 `error` |
| `kuiper\rpc\exception\ConnectionException` | 连接失败 |
| `kuiper\rpc\exception\RequestException` | HTTP 请求失败 / 非预期响应 |
| `kuiper\rpc\exception\TimedOutException` | 超时（具体 transporter 决定） |

业务错误码保留在 `RpcResponseException::getCode()` 中。

## 8. 自定义 Transporter / Codec

`RpcClientConfiguration` 内部使用：

```php
$transporter = new GuzzleHttpTransporter($httpClient);
$handler = new DefaultRpcRequestHandler(
    $transporter,
    new CodecRegistry([new HttpJsonRpcCodec()])
);
$executorFactory = new RpcExecutorFactory($handler, $middlewares, null, $serializer);
```

需要 TCP 或自定义传输时，可以手动构造 `RpcExecutorFactory` / `ProxyGenerator`：

```php
$transporter = new SocketTcpTransporter(Endpoint::fromAddress('127.0.0.1:9000'));
$handler = new DefaultRpcRequestHandler(
    $transporter,
    new CodecRegistry([new TcpJsonRpcCodec()])
);
$executorFactory = new RpcExecutorFactory($handler, $middlewares);
$proxy = (new ProxyGenerator($executorFactory))
    ->generate(DemoService::class);
$proxy->eval();
$service = new ($proxy->getClassName())($executorFactory);
```

## 9. 中间件

`RpcExecutorFactory` 构造参数支持中间件数组，但 `RpcClientConfiguration` 生成的代理默认使用空数组。

如需重试、熔断、访问日志或服务发现，请手动构造 `RpcExecutorFactory`，或覆盖对应接口的代理定义。详见 [中间件](/modules/rpc/middleware)。

## 10. 当前限制

- `RpcClientConfiguration` 只支持 `http` 协议。
- 默认不加载客户端中间件。
- 默认不启用服务发现，需要手动注入 `ServiceDiscovery` 中间件。
- 代理类通过 `eval()` 加载，生产环境建议缓存生成的代理类。
