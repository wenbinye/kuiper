# 服务发现

服务发现用于在客户端解析服务的实际地址，并支持简单的客户端负载均衡。

## 1. 核心接口

### ServiceResolverInterface

```php
interface ServiceResolverInterface
{
    public function resolve(ServiceLocatorInterface $serviceLocator): ?ServiceEndpoint;
}
```

### ServiceEndpoint

```php
$endpoint = new ServiceEndpoint([
    Endpoint::fromString('http://10.0.0.1:8080'),
    Endpoint::fromString('http://10.0.0.2:8080'),
]);

$endpoint->getEndpoints();
$endpoint->getEndpoint('10.0.0.1:8080');
$endpoint->isEmpty();
$endpoint->remove($endpoint);
```

## 2. ServiceDiscovery 中间件

```php
use kuiper\rpc\client\middleware\ServiceDiscovery;

$middleware = new ServiceDiscovery(
    serviceResolver: $resolver,
    cache: $cache,
    loadBalance: 'round_robin'
);
```

参数：

| 参数 | 说明 |
|------|------|
| `serviceResolver` | 服务地址解析器 |
| `cache` | PSR-16 缓存，缓存 `ServiceEndpoint` |
| `loadBalance` | `round_robin`（默认）或 `random` |

行为：

1. 以 `(string) ServiceLocator` 为 key 查询缓存
2. 缓存未命中时调用 `ServiceResolverInterface::resolve()`
3. 解析结果为空时抛 `ResolveAddressFailedException`
4. 按负载均衡策略选择一个 `Endpoint`
5. 写入请求：`$request->withEndpoint($endpoint)`

## 3. 自定义 Resolver

```php
use kuiper\rpc\message\ServiceLocatorInterface;
use kuiper\rpc\servicediscovery\ServiceEndpoint;
use kuiper\rpc\servicediscovery\ServiceResolverInterface;
use kuiper\rpc\transporter\Endpoint;

class ConfigServiceResolver implements ServiceResolverInterface
{
    public function __construct(private readonly array $services)
    {
    }

    public function resolve(ServiceLocatorInterface $locator): ?ServiceEndpoint
    {
        $addresses = $this->services[$locator->getName()] ?? [];

        return new ServiceEndpoint(array_map(
            static fn (string $address): Endpoint => Endpoint::fromString($address),
            $addresses
        ));
    }
}
```

配置：

```php
$resolver = new ConfigServiceResolver([
    'demo.DemoService' => [
        'http://10.0.0.1:8080',
        'http://10.0.0.2:8080',
    ],
]);
```

## 4. 接入客户端

`RpcClientConfiguration` 默认没有启用服务发现。需要手动构造
`RpcExecutorFactory`：

```php
use kuiper\rpc\client\DefaultRpcRequestHandler;
use kuiper\rpc\client\ProxyGenerator;
use kuiper\rpc\client\RpcExecutorFactory;
use kuiper\rpc\client\middleware\ServiceDiscovery;
use kuiper\rpc\codec\CodecRegistry;
use kuiper\rpc\codec\HttpJsonRpcCodec;
use kuiper\rpc\transporter\GuzzleHttpTransporter;

$handler = new DefaultRpcRequestHandler(
    new GuzzleHttpTransporter(new \GuzzleHttp\Client()),
    new CodecRegistry([new HttpJsonRpcCodec()])
);

$executorFactory = new RpcExecutorFactory($handler, [
    new ServiceDiscovery($resolver, $cache),
]);

$generated = (new ProxyGenerator($executorFactory))
    ->generate(DemoService::class);
$generated->eval();

$service = new ($generated->getClassName())($executorFactory);
```

> `HttpJsonRpcCodec::encodeRequest()` 使用 `RpcRequest::getEndpoint()` 生成 URI，
> 因此 `ServiceDiscovery` 必须在 codec 编码之前执行（即放在中间件链中）。

## 5. 缓存

`ServiceDiscovery` 需要 PSR-16 `CacheInterface`。可以使用：

- `kuiper\cache\SimpleCache`（基于 PSR-6 CacheItemPool）
- 任意 PSR-16 实现

示例：

```php
$cache = new \kuiper\cache\SimpleCache($cacheItemPool);
```

缓存 key 是 `ServiceLocator` 的字符串形式：

```text
namespace:name:version
```

## 6. 负载均衡

### round_robin

每个 service locator 维护独立计数：

```php
$index = $this->roundRobinIndexes[$locatorKey]++;
return $endpoints[$index % count($endpoints)];
```

### random

```php
return $endpoints[array_rand($endpoints)];
```

## 7. 错误处理

无法解析服务或地址列表为空时：

```php
throw new ResolveAddressFailedException($request, "Cannot resolve service $key", 0, $e);
```

调用方可以捕获 `ResolveAddressFailedException` 做降级或重试。

## 8. 当前限制

- `RpcClientConfiguration` 不读取服务发现配置，需要手动构造 `RpcExecutorFactory`。
- `ServiceDiscovery` 的缓存没有内置 TTL 管理，依赖传入的 PSR-16 缓存实现。
- 没有内置的健康检查/地址摘除机制；可在自定义 `ServiceResolverInterface` 中实现。
