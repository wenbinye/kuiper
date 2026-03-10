# 连接池

连接池是提高 RPC 性能的重要组件，通过复用连接减少创建和销毁连接的开销。Kuiper RPC 提供了基于 Swoole 的连接池实现。

## 连接池概述

### 为什么需要连接池

- **减少连接开销**：避免频繁创建和销毁连接
- **提高并发能力**：复用连接处理更多请求
- **降低延迟**：减少连接建立时间
- **资源控制**：限制最大连接数，防止资源耗尽

### PooledTransporter

连接池传输器包装普通传输器，提供连接池功能。

```php
namespace kuiper\rpc\transporter;

class PooledTransporter implements TransporterInterface
{
    public function __construct(
        private readonly PoolInterface $pool
    ) {}

    public function createSession(RequestInterface $request): SessionInterface
    {
        $conn = $this->pool->take();
        $session = $conn->createSession($request);

        return new PooledSession($this->pool, $conn, $session);
    }

    public function close(): void
    {
        $this->pool->close();
    }
}
```

## 连接池配置

### 基本配置

```php
<?php

declare(strict_types=1);

use kuiper\swoole\pool\PoolFactory;
use kuiper\rpc\transporter\PooledTransporter;
use kuiper\rpc\transporter\SocketTcpTransporter;
use kuiper\rpc\transporter\Endpoint;

// 创建连接池工厂
$poolFactory = new PoolFactory();

// 创建连接池
$pool = $poolFactory->createPool(
    'tcp-pool',                      // 连接池名称
    function () {
        // 连接创建函数
        $endpoint = new Endpoint('tcp', '192.168.1.100', 8080);
        return new SocketTcpTransporter($endpoint);
    },
    [
        'min_connections' => 5,       // 最小连接数
        'max_connections' => 100,     // 最大连接数
        'connect_timeout' => 5.0,     // 连接超时
        'wait_timeout' => 10.0,       // 等待连接超时
        'heartbeat' => -1,            // 心跳间隔（-1 禁用）
        'max_lifetime' => 3600,       // 连接最大存活时间（秒）
        'max_idle_time' => 60,        // 最大空闲时间（秒）
    ]
);

// 使用连接池传输器
$transporter = new PooledTransporter($pool);
```

### 配置选项说明

| 选项 | 类型 | 默认值 | 说明 |
|------|------|--------|------|
| min_connections | int | 0 | 最小连接数，连接池启动时创建 |
| max_connections | int | 10 | 最大连接数，超过则等待 |
| connect_timeout | float | 1.0 | 创建连接的超时时间（秒） |
| wait_timeout | float | 3.0 | 获取连接的等待超时（秒） |
| heartbeat | int | -1 | 心跳间隔（秒），-1 表示禁用 |
| max_lifetime | int | 0 | 连接最大存活时间（秒），0 表示永久 |
| max_idle_time | int | 60 | 最大空闲时间（秒），超过则关闭 |

## 连接池使用

### 与 RPC 客户端集成

```php
<?php

declare(strict_types=1);

use kuiper\rpc\client\RpcClient;
use kuiper\rpc\client\RpcResponseFactory;
use kuiper\rpc\transporter\PooledTransporter;

// 创建连接池传输器
$transporter = new PooledTransporter($pool);

// 创建 RPC 客户端
$responseFactory = new RpcResponseFactory();
$rpcClient = new RpcClient($transporter, $responseFactory);
```

### 配置类

```php
<?php

declare(strict_types=1);

namespace App\Configuration;

use kuiper\di\attribute\Configuration;
use kuiper\di\attribute\Bean;
use kuiper\swoole\pool\PoolFactory;
use kuiper\rpc\transporter\{
    PooledTransporter,
    SocketTcpTransporter,
    Endpoint
};

#[Configuration]
class ConnectionPoolConfiguration
{
    public function __construct(
        private readonly PoolFactory $poolFactory
    ) {
    }

    #[Bean('user-service.transporter')]
    public function userServiceTransporter(): PooledTransporter
    {
        $pool = $this->poolFactory->createPool(
            'user-service-pool',
            fn() => new SocketTcpTransporter(
                new Endpoint('tcp', 'user-service', 8080)
            ),
            [
                'min_connections' => 10,
                'max_connections' => 100,
                'connect_timeout' => 5.0,
                'wait_timeout' => 10.0,
            ]
        );

        return new PooledTransporter($pool);
    }

    #[Bean('order-service.transporter')]
    public function orderServiceTransporter(): PooledTransporter
    {
        $pool = $this->poolFactory->createPool(
            'order-service-pool',
            fn() => new SocketTcpTransporter(
                new Endpoint('tcp', 'order-service', 8080)
            ),
            [
                'min_connections' => 20,
                'max_connections' => 200,
            ]
        );

        return new PooledTransporter($pool);
    }
}
```

### 使用属性注解

```php
<?php

declare(strict_types=1);

namespace App\Client;

use kuiper\rpc\attribute\RpcClient;
use kuiper\di\attribute\Component;

#[RpcClient(service: 'user-service', endpoint: 'tcp://user-service:8080')]
#[Component]
class UserServiceClient
{
    // 传输器会自动使用连接池
}
```

## 连接池管理

### 获取连接状态

```php
<?php

declare(strict_types=1);

use kuiper\swoole\pool\PoolInterface;

/** @var PoolInterface $pool */
$stats = $pool->getStats();

echo "当前连接数: ".$stats->getCurrentConnections()."\n";
echo "空闲连接数: ".$stats->getIdleConnections()."\n";
echo "正在使用的连接数: ".$stats->getActiveConnections()."\n";
echo "总创建连接数: ".$stats->getTotalConnections()."\n";
```

### 动态调整连接池大小

```php
<?php

// 增加最大连接数
$pool->setMaxConnections(200);

// 预热连接池（创建到最小连接数）
$pool->init();
```

### 关闭连接池

```php
<?php

// 关闭所有连接
$pool->close();

// 检查连接池是否关闭
if ($pool->isClosed()) {
    echo "连接池已关闭\n";
}
```

## 连接池最佳实践

### 1. 根据业务特点配置大小

```php
<?php

// 高并发、快速响应的服务
$pool = $poolFactory->createPool('fast-service-pool', $factory, [
    'min_connections' => 50,
    'max_connections' => 500,
]);

// 低并发、耗时较长的服务
$pool = $poolFactory->createPool('slow-service-pool', $factory, [
    'min_connections' => 5,
    'max_connections' => 50,
]);
```

### 2. 设置合理的超时时间

```php
<?php

$pool = $poolFactory->createPool('service-pool', $factory, [
    // 连接创建超时：根据网络情况设置
    'connect_timeout' => 5.0,

    // 等待连接超时：避免请求堆积
    'wait_timeout' => 10.0,

    // 连接最大存活时间：定期刷新连接
    'max_lifetime' => 3600,

    // 最大空闲时间：回收空闲连接
    'max_idle_time' => 300,
]);
```

### 3. 启用连接池预热

```php
<?php

declare(strict_types=1);

namespace App\Bootstrap;

use kuiper\swoole\pool\PoolInterface;

class ConnectionPoolWarmup
{
    public function __construct(
        private readonly PoolInterface $pool
    ) {
    }

    public function warmup(): void
    {
        // 应用启动时预热连接池
        $this->pool->init();
    }
}
```

### 4. 监控连接池状态

```php
<?php

declare(strict_types=1);

namespace App\Monitor;

use kuiper\swoole\pool\PoolInterface;

class ConnectionPoolMonitor
{
    public function __construct(
        private readonly PoolInterface $pool
    ) {
    }

    public function getMetrics(): array
    {
        $stats = $this->pool->getStats();

        return [
            'current_connections' => $stats->getCurrentConnections(),
            'active_connections' => $stats->getActiveConnections(),
            'idle_connections' => $stats->getIdleConnections(),
            'total_created' => $stats->getTotalConnections(),
            'utilization' => $stats->getCurrentConnections() / $pool->getMaxConnections(),
        ];
    }
}
```

### 5. 处理连接池耗尽

```php
<?php

declare(strict_types=1);

use kuiper\swoole\exception\PoolTimeoutException;

try {
    $response = $rpcClient->handle($request);
} catch (PoolTimeoutException $e) {
    // 连接池耗尽，返回错误或降级处理
    error_log('Connection pool exhausted: '.$e->getMessage());
    throw new \RuntimeException('Service temporarily unavailable');
}
```

## 完整示例

### 配置文件

```php
<?php
// config/pools.php

return [
    'application' => [
        'pools' => [
            'user-service' => [
                'min_connections' => 10,
                'max_connections' => 100,
                'connect_timeout' => 5.0,
                'wait_timeout' => 10.0,
                'max_lifetime' => 3600,
                'max_idle_time' => 300,
            ],
            'order-service' => [
                'min_connections' => 20,
                'max_connections' => 200,
                'connect_timeout' => 5.0,
                'wait_timeout' => 10.0,
            ],
            'payment-service' => [
                'min_connections' => 5,
                'max_connections' => 50,
                'connect_timeout' => 3.0,
                'wait_timeout' => 5.0,
            ],
        ],
    ],
];
```

### 配置类

```php
<?php

declare(strict_types=1);

namespace App\Configuration;

use kuiper\di\attribute\Configuration;
use kuiper\di\attribute\Bean;
use kuiper\helper\Properties;
use kuiper\swoole\pool\PoolFactory;
use kuiper\rpc\transporter\{
    PooledTransporter,
    SocketTcpTransporter,
    SwooleCoroutineTcpTransporter,
    Endpoint
};

#[Configuration]
class PoolConfiguration
{
    public function __construct(
        private readonly PoolFactory $poolFactory,
        private readonly Properties $config
    ) {
    }

    #[Bean('pools.initializer')]
    public function initializePools(): void
    {
        $pools = $this->config->get('application.pools', []);

        foreach ($pools as $service => $config) {
            $this->createServicePool($service, $config);
        }
    }

    private function createServicePool(string $service, array $config): PooledTransporter
    {
        $endpoint = new Endpoint(
            'tcp',
            getenv(strtoupper($service).'_HOST'),
            (int) getenv(strtoupper($service).'_PORT')
        );

        $pool = $this->poolFactory->createPool(
            $service.'-pool',
            fn() => new SwooleCoroutineTcpTransporter($endpoint),
            $config
        );

        return new PooledTransporter($pool);
    }
}
```

### RPC 客户端

```php
<?php

declare(strict_types=1);

namespace App\Client;

use kuiper\rpc\attribute\RpcClient;
use kuiper\rpc\attribute\Retry;
use kuiper\rpc\attribute\CircuitBreaker;
use kuiper\di\attribute\Component;

#[RpcClient(service: 'user-service', version: '1.0')]
#[Retry(maxRetries: 3)]
#[CircuitBreaker]
#[Component]
class UserServiceClient
{
    // 连接池由容器自动配置
}
```

## 性能优化

### 1. 批量操作复用连接

```php
<?php

use Swoole\Coroutine;

Coroutine\run(function () use ($rpcClient) {
    // 批量调用会复用同一个连接池中的连接
    $results = Coroutine\batch([
        fn() => $userService->getUser(1),
        fn() => $userService->getUser(2),
        fn() => $userService->getUser(3),
    ]);
});
```

### 2. 合理设置心跳

```php
<?php

// 长连接场景启用心跳
$pool = $poolFactory->createPool('pool', $factory, [
    'heartbeat' => 60, // 每60秒心跳一次
]);
```

### 3. 定期回收空闲连接

```php
<?php

$pool = $poolFactory->createPool('pool', $factory, [
    'max_idle_time' => 300, // 5分钟无活动则回收
]);
```

## 故障处理

### 连接创建失败

```php
<?php

declare(strict_types=1);

namespace App\Exception;

use kuiper\swoole\exception\PoolException;

class ConnectionFailureHandler
{
    public function handle(PoolException $e): void
    {
        error_log('Connection pool error: '.$e->getMessage());

        // 降级处理
        // 1. 返回缓存数据
        // 2. 返回默认值
        // 3. 抛出友好错误
    }
}
```

### 连接健康检查

```php
<?php

declare(strict_types=1);

namespace App\Health;

use kuiper\swoole\pool\PoolInterface;

class ConnectionPoolHealthCheck
{
    public function __construct(
        private readonly PoolInterface $pool
    ) {
    }

    public function check(): array
    {
        $stats = $this->pool->getStats();

        $utilization = $stats->getCurrentConnections() / $this->pool->getMaxConnections();

        return [
            'healthy' => $utilization < 0.9,
            'utilization' => round($utilization * 100, 2).'%',
            'connections' => $stats->getCurrentConnections(),
            'max_connections' => $this->pool->getMaxConnections(),
        ];
    }
}
```

## 相关文档

- [传输器](./transporters.md) - 了解各种传输器
- [Swoole 集成](./swoole-integration.md) - Swoole 环境配置
- [客户端使用](./client.md) - RPC 客户端配置
