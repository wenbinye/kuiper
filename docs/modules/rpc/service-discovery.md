# 服务发现

服务发现是微服务架构中的核心组件，允许服务实例动态注册和发现，无需硬编码服务地址。Kuiper RPC 提供了灵活的服务发现机制，支持多种实现方式。

## 服务发现概述

### 核心接口

```php
namespace kuiper\rpc\servicediscovery;

interface ServiceResolverInterface
{
    /**
     * 解析服务地址
     *
     * @param ServiceLocatorInterface $serviceLocator 服务定位器
     * @return ServiceEndpoint|null 服务端点，如果服务不存在返回 null
     */
    public function resolve(ServiceLocatorInterface $serviceLocator): ?ServiceEndpoint;
}
```

### 服务端点

```php
class ServiceEndpoint
{
    public function __construct(
        private readonly ServiceLocatorInterface $serviceLocator,
        private readonly array $endpoints // Endpoint[]
    ) {}

    // 获取所有端点
    public function getEndpoints(): array;

    // 根据地址获取端点
    public function getEndpoint(string $address): ?Endpoint;

    // 添加端点
    public function add(Endpoint $endpoint): ServiceEndpoint;

    // 移除端点
    public function remove(Endpoint $endpoint): ServiceEndpoint;

    // 检查是否为空
    public function isEmpty(): bool;
}
```

## 内置服务解析器

### InMemoryServiceResolver

内存服务解析器，最简单的实现，适合开发和测试环境。

#### 特性

- 纯内存存储
- 支持服务注册和注销
- 无外部依赖
- 适合单机或小规模部署

#### 使用示例

```php
<?php

declare(strict_types=1);

use kuiper\rpc\servicediscovery\InMemoryServiceResolver;

// 从数组创建
$serviceResolver = InMemoryServiceResolver::create([
    'user-service' => 'tcp://192.168.1.10:8080,tcp://192.168.1.11:8080',
    'order-service' => 'tcp://192.168.1.20:8080',
]);

// 手动注册
$serviceResolver = new InMemoryServiceResolver();
$serviceEndpoint = ServiceEndpoint::fromString('user-service:tcp://192.168.1.10:8080');
// $serviceResolver->register($service);
```

#### 动态注册

```php
<?php

declare(strict_types=1);

use kuiper\rpc\server\Service;
use kuiper\rpc\server\ServerPort;

$service = new Service(
    new ServiceLocator('user-service', '1.0'),
    new ServerPort(ServerType::TCP, '192.168.1.10', 8080),
    100 // 权重
);

$serviceResolver->register($service);
```

#### 适用场景

- 开发环境
- 测试环境
- 单机部署
- 小规模微服务

### DnsServiceResolver

DNS 服务解析器，通过 DNS 查询服务地址。

#### 特性

- 使用标准 DNS 协议
- 支持多 A 记录负载均衡
- 与 DNS 服务器集成
- 支持 DNS 缓存

#### 使用示例

```php
<?php

declare(strict_types=1);

use kuiper\rpc\servicediscovery\DnsServiceResolver;
use kuiper\rpc\servicediscovery\dns\NativeDnsResolver;

$dnsResolver = new NativeDnsResolver();
$serviceResolver = new DnsServiceResolver($dnsResolver);

// 查询服务
$serviceEndpoint = $serviceResolver->resolve(
    new ServiceLocator('user-service', '1.0')
);
```

#### DNS 配置

```
# /etc/hosts 或 DNS 服务器
192.168.1.10  user-service-1
192.168.1.11  user-service-2
192.168.1.12  user-service-3
```

#### 适用场景

- 与 Kubernetes 集成
- 与云服务集成
- 已有 DNS 基础设施

### ChainedServiceResolver

链式服务解析器，按顺序尝试多个解析器。

#### 特性

- 支持多个解析器组合
- 按优先级查找
- 第一个成功的解析器返回结果
- 灵活的配置方式

#### 使用示例

```php
<?php

declare(strict_types=1);

use kuiper\rpc\servicediscovery\{
    ChainedServiceResolver,
    InMemoryServiceResolver,
    DnsServiceResolver
};

$chainedResolver = new ChainedServiceResolver([
    new InMemoryServiceResolver(), // 优先使用内存配置
    new DnsServiceResolver(),       // 回退到 DNS
]);

$serviceEndpoint = $chainedResolver->resolve(
    new ServiceLocator('user-service', '1.0')
);
```

#### 适用场景

- 多环境部署
- 降级策略
- 灾备切换

### CachedServiceResolver

缓存服务解析器，包装其他解析器添加缓存功能。

#### 特性

- 减少服务查询开销
- 可配置缓存过期时间
- 支持缓存失效
- 提高性能

#### 使用示例

```php
<?php

declare(strict_types=1);

use kuiper\rpc\servicediscovery\{
    CachedServiceResolver,
    InMemoryServiceResolver
};
use Psr\SimpleCache\CacheInterface;

$underlyingResolver = new InMemoryServiceResolver();
$cache = new \Symfony\Component\Cache\Adapter\ ArrayAdapterAdapter();

$cachedResolver = new CachedServiceResolver(
    $underlyingResolver,
    $cache,
    3600 // 缓存时间（秒）
);
```

#### 适用场景

- 高并发环境
- 服务地址变化不频繁
- 需要降低查询延迟

## 负载均衡

服务发现支持多种负载均衡算法：

### Equality

相等权重，所有端点概率相同。

```php
use kuiper\rpc\servicediscovery\loadbalance\LoadBalanceAlgorithm;
use kuiper\rpc\servicediscovery\loadbalance\Equality;

$algorithm = LoadBalanceAlgorithm::EQUALITY;
// 或
$loadBalance = new Equality(['192.168.1.10', '192.168.1.11']);
```

### Random

随机选择端点。

```php
use kuiper\rpc\servicediscovery\loadbalance\Random;

$loadBalance = new Random(['192.168.1.10', '192.168.1.11']);
```

### RoundRobin

轮询选择，考虑权重。

```php
use kuiper\rpc\servicediscovery\loadbalance\RoundRobin;

$loadBalance = new RoundRobin(
    ['192.168.1.10', '192.168.1.11'],
    [100, 200] // 权重
);
```

### 配置负载均衡

```php
<?php
// config/services.php

return [
    'application' => [
        'client' => [
            'service_discovery' => [
                'load_balance' => LoadBalanceAlgorithm::ROUND_ROBIN,
            ],
        ],
    ],
];
```

## 服务发现中间件

服务发现通过中间件自动集成到 RPC 调用中。

```php
<?php

declare(strict_types=1);

use kuiper\rpc\client\middleware\ServiceDiscovery;

$middleware = new ServiceDiscovery(
    $serviceResolver,
    $cache,
    LoadBalanceAlgorithm::ROUND_ROBIN
);
```

## 完整配置示例

### 开发环境配置

```php
<?php
// config/services.php

use kuiper\rpc\servicediscovery\InMemoryServiceResolver;
use kuiper\rpc\servicediscovery\ServiceResolverInterface;

return [
    ServiceResolverInterface::class => InMemoryServiceResolver::create([
        'user-service' => 'tcp://localhost:8080',
        'order-service' => 'tcp://localhost:8081',
        'payment-service' => 'tcp://localhost:8082',
    ]),
];
```

### 生产环境配置

```php
<?php
// config/services.php

use kuiper\rpc\servicediscovery\{
    DnsServiceResolver,
    CachedServiceResolver,
    dns\NativeDnsResolver
};

$dnsResolver = new NativeDnsResolver();
$dnsServiceResolver = new DnsServiceResolver($dnsResolver);

// 使用缓存包装
$cache = $container->get(CacheInterface::class);
$cachedResolver = new CachedServiceResolver(
    $dnsServiceResolver,
    $cache,
    60 // 缓存1分钟
);

return [
    ServiceResolverInterface::class => $cachedResolver,
];
```

### Kubernetes 环境

```php
<?php
// config/services.php

use kuiper\rpc\servicediscovery\DnsServiceResolver;
use kuiper\rpc\servicediscovery\dns\NativeDnsResolver;

// Kubernetes Service DNS 格式: <service-name>.<namespace>.svc.cluster.local
$dnsResolver = new NativeDnsResolver();
$serviceResolver = new DnsServiceResolver($dnsResolver);

return [
    ServiceResolverInterface::class => $serviceResolver,
];
```

### 服务端配置

```php
<?php

declare(strict_types=1);

namespace App\Server;

use kuiper\rpc\server\Service;
use kuiper\rpc\server\ServerPort;
use kuiper\rpc\server\ServiceRegistryInterface;
use kuiper\rpc\servicediscovery\InMemoryServiceResolver;

class ServiceRegistration
{
    public function __construct(
        private readonly ServiceRegistryInterface $serviceRegistry
    ) {
    }

    public function register(): void
    {
        $service = new Service(
            new ServiceLocator('user-service', '1.0'),
            new ServerPort(ServerType::TCP, '0.0.0.0', 8080),
            100
        );

        $this->serviceRegistry->register($service);
    }
}
```

## 完整示例：微服务架构

### 服务提供者（用户服务）

```php
<?php

declare(strict_types=1);

namespace App\UserService;

use kuiper\swoole\kernel\ServerKernel;
use kuiper\rpc\server\Service;
use kuiper\rpc\server\ServiceRegistryInterface;

class UserServiceKernel extends ServerKernel
{
    public function start(): void
    {
        // 启动 RPC 服务
        $this->startRpcServer(8080);

        // 注册服务
        $service = new Service(
            new ServiceLocator('user-service', '1.0'),
            $this->getServerPort(),
            100
        );

        $this->getContainer()
            ->get(ServiceRegistryInterface::class)
            ->register($service);
    }
}
```

### 服务消费者（订单服务）

```php
<?php

declare(strict_types=1);

namespace App\OrderService\Client;

use kuiper\rpc\attribute\RpcClient;
use kuiper\rpc\attribute\Retry;
use kuiper\rpc\attribute\CircuitBreaker;
use kuiper\di\attribute\Component;

#[RpcClient(service: 'user-service', version: '1.0')]
#[Retry]
#[CircuitBreaker]
#[Component]
class UserServiceClient
{
    public function getUser(int $id): ?array
    {
        // 通过服务发现调用用户服务
    }

    public function getUsers(array $ids): array
    {
        // 批量获取用户
    }
}
```

### 配置文件

```php
<?php
// src/container.php

return [
    'component_scan' => [
        'App\\OrderService\\Client',
    ],
];
```

```php
<?php
// config/services.php

use kuiper\rpc\servicediscovery\InMemoryServiceResolver;

return [
    'service_resolver' => InMemoryServiceResolver::create([
        'user-service' => implode(',', [
            'tcp://user-service-1:8080',
            'tcp://user-service-2:8080',
            'tcp://user-service-3:8080',
        ]),
    ]),
];
```

## 服务健康检查

### 故障剔除

```php
<?php

declare(strict_types=1);

namespace App\Listener;

use kuiper\rpc\exception\ConnectionException;
use kuiper\rpc\client\listener\RetryOnRetryRemoveEndpointListener;

class RemoveFailedEndpointListener extends RetryOnRetryRemoveEndpointListener
{
    protected function shouldRemoveEndpoint(\Throwable $e): bool
    {
        return $e instanceof ConnectionException
            || $e instanceof \kuiper\rpc\exception\TimedOutException;
    }
}
```

### 健康检查端点

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use kuiper\web\attribute\Controller;
use kuiper\web\attribute\GetMapping;

#[Controller]
class HealthController
{
    #[GetMapping('/health')]
    public function health(): array
    {
        return [
            'status' => 'ok',
            'timestamp' => time(),
        ];
    }

    #[GetMapping('/ready')]
    public function ready(): array
    {
        // 检查依赖服务是否就绪
        return ['ready' => true];
    }

    #[GetMapping('/live')]
    public function live(): array
    {
        // 检查服务是否存活
        return ['alive' => true];
    }
}
```

## 最佳实践

### 1. 使用环境变量

```php
<?php

$services = [
    'user-service' => getenv('USER_SERVICE_ENDPOINTS'),
    'order-service' => getenv('ORDER_SERVICE_ENDPOINTS'),
];

$serviceResolver = InMemoryServiceResolver::create($services);
```

### 2. 配置合理的缓存时间

```php
<?php

// 开发环境：短缓存时间
$cachedResolver = new CachedServiceResolver($resolver, $cache, 10);

// 生产环境：较长缓存时间
$cachedResolver = new CachedServiceResolver($resolver, $cache, 300);
```

### 3. 使用权重分配流量

```php
<?php

use kuiper\rpc\servicediscovery\Endpoint;

$endpoints = [
    new Endpoint('tcp', 'server-1', 8080, options: ['weight' => 100]),
    new Endpoint('tcp', 'server-2', 8080, options: ['weight' => 200]), // 更多流量
];
```

### 4. 实现服务注册中心

```php
<?php

declare(strict_types=1);

namespace App\ServiceDiscovery;

use kuiper\rpc\servicediscovery\ServiceResolverInterface;
use kuiper\rpc\message\ServiceLocatorInterface;
use kuiper\rpc\servicediscovery\ServiceEndpoint;

class ConsulServiceResolver implements ServiceResolverInterface
{
    public function __construct(
        private readonly \Consul\Client $consulClient
    ) {
    }

    public function resolve(ServiceLocatorInterface $serviceLocator): ?ServiceEndpoint
    {
        $serviceName = $serviceLocator->getName();

        // 从 Consul 查询健康的服务实例
        $services = $this->consulClient->health->service($serviceName, passing: true);

        if (empty($services)) {
            return null;
        }

        $endpoints = array_map(function ($service) {
            return new Endpoint(
                'tcp',
                $service['Service']['Address'],
                $service['Service']['Port']
            );
        }, $services);

        return new ServiceEndpoint($serviceLocator, $endpoints);
    }
}
```

### 5. 监控服务发现状态

```php
<?php

declare(strict_types=1);

namespace App\Monitor;

use kuiper\rpc\servicediscovery\ServiceResolverInterface;
use kuiper\rpc\servicediscovery\InMemoryServiceResolver;

class ServiceDiscoveryMonitor
{
    public function __construct(
        private readonly ServiceResolverInterface $serviceResolver
    ) {
    }

    public function checkServices(): array
    {
        $services = ['user-service', 'order-service', 'payment-service'];
        $status = [];

        foreach ($services as $service) {
            $endpoint = $this->serviceResolver->resolve(
                new ServiceLocator($service)
            );

            $status[$service] = [
                'available' => $endpoint !== null,
                'endpoints' => $endpoint?->getEndpoints() ?? [],
            ];
        }

        return $status;
    }
}
```

## 相关文档

- [中间件](./middleware.md) - 服务发现中间件详细说明
- [客户端使用](./client.md) - RPC 客户端配置
- [连接池](./connection-pool.md) - 使用连接池提高性能
