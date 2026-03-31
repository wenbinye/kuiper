# RPC Client 声明式配置设计方案

**日期**: 2026-03-31
**目标**: 实现声明式 RPC 代理注入 — `#[RpcClient]` 标注的接口由 DI 容器自动生成代理并注入

## 背景

当前 RPC Client 调用链路需要使用者手动构建：

```php
// 手动创建
$httpClient = new \GuzzleHttp\Client();
$transporter = new GuzzleHttpTransporter($httpClient);
$handler = new DefaultRpcRequestHandler($transporter, new CodecRegistry([new HttpJsonRpcCodec()]));
$serializer = new Serializer(null, [\DateTimeImmutable::class => new DateTimeNormalizer()]);
$executorFactory = new RpcExecutorFactory($handler, [], null, $serializer, null);
$proxyGenerator = new ProxyGenerator($executorFactory);
$proxy = $proxyGenerator->generate(MyServiceInterface::class);
```

**目标**：改为声明式，由容器自动处理：

```php
// 用户只需声明
#[RpcClient(service: 'OrderService', ns: 'App\\Services')]
interface OrderServiceInterface { ... }

// 消费者直接注入
class OrderController {
    public function __construct(private OrderServiceInterface $orderService) {}
}
```

## 整体架构

### 调用链路

```
用户代码: #[RpcClient(service: 'OrderService')]
  ↓
容器初始化:
  ComponentCollection 扫描 #[RpcClient] 属性
    → RpcClientConfiguration.createRpcClientProxy()
      → 读取 application.rpc_client.{service} 配置
      → 创建 GuzzleHttpTransporter(endpoint)
      → 创建 RpcExecutorFactory(transporter, serializer, reflectionFactory)
      → 创建 ProxyGenerator 生成代理类
      → 注册 interfaceName → proxyInstance
    → DI 容器注入到消费者
```

### 配置结构

#### `#[RpcClient]` 属性（已有）

```php
#[\Attribute(\Attribute::TARGET_CLASS)]
class RpcClient extends Component
{
    public function __construct(
        private readonly string $ns = '',      // 命名空间
        private readonly string $service = '',  // 服务名
        private readonly string $version = '',  // 版本
        private readonly string $serialization = 'jsonrpc',
        private readonly ?string $name = null,
    ) {}
}
```

#### `application.rpc_client` 配置

```php
// application.rpc_client 配置结构
[
    'default' => [
        'host' => 'localhost',    // 默认主机
        'port' => 8080,          // 默认端口
        'path' => '/rpc',        // 默认路径
    ],
    'OrderService' => [
        'host' => 'order-service.internal',
        'port' => 8080,
        'path' => '/api/v1/rpc',
    ],
    'ProductService' => [
        // 未指定的字段继承 default
    ],
]
```

**Env 覆盖**：格式 `HTTP_RPC_CLIENT_{SERVICE}__{KEY}`
- `HTTP_RPC_CLIENT_ORDERSERVICE__HOST=staging-order.internal`
- `HTTP_RPC_CLIENT_PRODUCTSERVICE__PATH=/api/v2/rpc`

### 组件职责

| 组件 | 职责 |
|------|------|
| `RpcClientConfiguration` | 扫描 `#[RpcClient]` 接口，注册代理工厂到容器 |
| `RpcExecutorFactory` | 已有 — 创建 RpcExecutor |
| `RpcRequestFactory` | 已有 — 构建 RPC 请求，序列化 DTO 参数 |
| `RpcExecutor` | 已有 — 执行 RPC，**反序列化返回值** |
| `ProxyGenerator` | 已有 — 生成代理类 |
| `GuzzleHttpTransporter` | 已有 — HTTP 传输 |

## 详细设计

### 1. RpcClientConfiguration

```php
<?php
namespace kuiper\rpc;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use kuiper\di\attribute\Bean;
use kuiper\di\attribute\Configuration;
use kuiper\di\ComponentCollection;
use kuiper\di\DefinitionConfiguration;
use kuiper\helper\ConfigAwareInterface;
use kuiper\helper\ConfigAwareTrait;
use kuiper\http\client\attribute\HttpClient;
use kuiper\reflection\ReflectionDocBlockFactoryInterface;
use kuiper\rpc\attribute\RpcClient;
use kuiper\rpc\client\DefaultRpcRequestHandler;
use kuiper\rpc\client\ProxyGenerator;
use kuiper\rpc\client\RpcExecutorFactory;
use kuiper\rpc\codec\CodecInterface;
use kuiper\rpc\codec\CodecRegistry;
use kuiper\rpc\codec\HttpJsonRpcCodec;
use kuiper\rpc\transporter\GuzzleHttpTransporter;
use kuiper\serializer\SerializerInterface;
use Psr\Container\ContainerInterface;

#[Configuration(dependsOn: [
    \kuiper\serializer\SerializerConfiguration::class,
    \kuiper\reflection\ReflectionConfiguration::class,
])]
class RpcClientConfiguration implements DefinitionConfiguration, ConfigAwareInterface
{
    use ConfigAwareTrait;

    public function getDefinitions(): array
    {
        $this->config->mergeWhenAbsent([
            'application' => [
                'rpc_client' => [
                    'default' => [
                        'host' => 'localhost',
                        'port' => 8080,
                        'path' => '/rpc',
                    ],
                ],
            ],
        ]);

        return $this->createRpcClientProxies();
    }

    private function createRpcClientProxies(): array
    {
        $self = $this;
        $definitions = [];
        foreach (ComponentCollection::getComponents(RpcClient::class) as $component) {
            $interfaceName = $component->getComponentClass()->getName();
            $rpcClientAttribute = $component->getComponentAttribute();
            $definitions[$interfaceName] = factory(
                function (ContainerInterface $container) use ($self, $interfaceName, $rpcClientAttribute) {
                    $executorFactory = $self->createExecutorFactory($container, $interfaceName, $rpcClientAttribute);
                    $proxyGenerator = new ProxyGenerator($executorFactory);
                    $generated = $proxyGenerator->generate($interfaceName);
                    $generated->eval();

                    return new $generated->getClassName()($executorFactory);
                }
            );
        }

        return $definitions;
    }

    private function createExecutorFactory(
        ContainerInterface $container,
        string $interfaceName,
        RpcClient $rpcClient
    ): RpcExecutorFactory {
        $rpcConfig = $this->config->get('application.rpc_client', []);
        $defaultConfig = $rpcConfig['default'] ?? [];
        $serviceName = $rpcClient->getService() ?: $interfaceName;
        $serviceConfig = $rpcConfig[$serviceName] ?? [];

        // Env 覆盖（Env > serviceConfig > default）
        $envOptions = $this->envOptions($serviceName);
        $config = array_merge($defaultConfig, $serviceConfig, $envOptions);

        // 构建 endpoint URL
        $host = $config['host'] ?? 'localhost';
        $port = $config['port'] ?? 8080;
        $path = $config['path'] ?? '/rpc';
        $protocol = ($port === 443) ? 'https' : 'http';
        $endpoint = "{$protocol}://{$host}:{$port}{$path}";

        // 创建 transporter
        $httpClient = new Client(['base_uri' => $endpoint]);
        $transporter = new GuzzleHttpTransporter($httpClient);

        // 创建 handler（支持序列化类型）
        $codecRegistry = new CodecRegistry($this->createCodecs($rpcClient));
        $handler = new DefaultRpcRequestHandler($transporter, $codecRegistry);

        // 获取依赖
        $serializer = $container->get(SerializerInterface::class);
        $reflectionFactory = $container->get(ReflectionDocBlockFactoryInterface::class);

        return new RpcExecutorFactory(
            $handler,
            [],
            null, // rpcRequestFactory
            $serializer,
            $reflectionFactory,
        );
    }

    /**
     * @return CodecInterface[]
     */
    private function createCodecs(RpcClient $rpcClient): array
    {
        $codecs = [];
        $serialization = $rpcClient->getSerialization() ?: 'jsonrpc';

        return match ($serialization) {
            'jsonrpc' => [new HttpJsonRpcCodec()],
            // 其他序列化类型（如 protobuf）可在此扩展
            default => [new HttpJsonRpcCodec()],
        };
    }

    private function envOptions(string $serviceName): array
    {
        $prefix = 'HTTP_RPC_CLIENT_' . str_replace(['.', '\\'], '_', strtoupper($serviceName)) . '__';
        $options = [];
        foreach (env() as $key => $value) {
            if (str_starts_with($key, $prefix)) {
                $name = strtolower(substr($key, strlen($prefix)));
                $options[$name] = $value;
            }
        }

        return $options;
    }
}
```

### 2. `#[RpcClient]` 属性（保持不变）

当前 `#[RpcClient]` 属性已支持 `ns`、`service`、`version`、`serialization`，无需修改。

### 3. 服务名解析

```php
private function getServiceName(string $interfaceName): string
{
    $refClass = new \ReflectionClass($interfaceName);
    $attributes = $refClass->getAttributes(RpcClient::class, ...);
    // 优先用 RpcClient.service，其次用接口名
    return $rpcClient->getService() ?: $interfaceName;
}
```

## 使用示例

### 1. 定义 RPC 接口

```php
<?php
namespace App\Services;

use kuiper\rpc\attribute\RpcClient;

#[RpcClient(service: 'OrderService', ns: 'App\\Services', version: '1.0')]
interface OrderServiceInterface
{
    public function getOrder(string $orderId): Order;

    public function createOrder(CreateOrder $data): int;
}
```

### 2. 消费者注入

```php
<?php
namespace App\Controllers;

class OrderController
{
    public function __construct(
        private OrderServiceInterface $orderService
    ) {}

    public function get(string $orderId): Order
    {
        return $this->orderService->getOrder($orderId);
    }
}
```

### 3. 配置 endpoint

```php
// src/config.php
return [
    'application' => [
        'rpc_client' => [
            'default' => [
                'host' => 'localhost',
                'port' => 8080,
                'path' => '/rpc',
            ],
            'OrderService' => [
                'host' => 'order-service.prod.svc',
                'port' => 8080,
                'path' => '/api/v1/rpc',
            ],
        ],
    ],
];
```

## 边界情况处理

| 场景 | 处理方式 |
|------|---------|
| `#[RpcClient]` 接口无对应配置 | 使用 `default` 配置 |
| `default` 配置也缺失 | 使用 `localhost:8080/rpc` |
| `Serializer` 未注册 | 容器从 `SerializerConfiguration` 自动获取 |
| `ReflectionDocBlockFactory` 未注册 | 容器从 `ReflectionConfiguration` 自动获取 |
| 接口无 `#[RpcClient]` 属性 | 不注册，由用户手动创建 |

## 依赖关系

```
RpcClientConfiguration
  ← SerializerConfiguration (SerializerInterface)
  ← ReflectionConfiguration (ReflectionDocBlockFactoryInterface)
  ← DefaultRpcRequestHandler
  ← GuzzleHttpTransporter
  ← ProxyGenerator
  ← RpcExecutorFactory
  ← RpcRequestFactory (序列化 DTO)
  ← RpcExecutor (反序列化返回值)
```

## 文件变更清单

| 操作 | 文件 |
|------|------|
| 新建 | `src/rpc/RpcClientConfiguration.php` |
| 修改 | 无（`#[RpcClient]` 属性保持不变） |

## 实现注意事项

- **第一版仅支持 GuzzleHttpTransporter**：其他传输器（Socket/Swoole）后续扩展
- **不使用 TransporterFactory**：避免引入额外接口依赖
- **不修改现有 `#[RpcClient]` 属性**：元数据完整，现有代码兼容
- **Codec 自动注册**：`HttpJsonRpcCodec` 直接实例化，无需从容器获取
- **每个接口创建独立的 `RpcExecutorFactory`**：避免共享状态
