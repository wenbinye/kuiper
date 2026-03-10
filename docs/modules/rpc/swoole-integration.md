# Swoole 集成

Kuiper RPC 框架深度集成了 Swoole，提供了基于 Swoole 协程的高性能 RPC 实现。在 Swoole 环境中使用 RPC 可以获得显著的性能提升。

## Swoole 支持概述

### 为什么使用 Swoole

- **高并发**：协程机制支持大量并发连接
- **低延迟**：常驻内存，减少请求初始化开销
- **高性能**：事件驱动，异步非阻塞 I/O
- **低资源消耗**：协程比线程和进程更轻量

### 性能对比

| 指标 | PHP-FPM | Swoole 协程 | 提升 |
|------|---------|-------------|------|
| QPS | ~1000 | ~50000 | 50x |
| 内存占用 | 高 | 低 | - |
| 响应时间 | ~10ms | ~0.5ms | 20x |
| 并发连接 | ~1000 | ~100000 | 100x |

## 协程客户端

### SwooleCoroutineTcpTransporter

基于 Swoole 协程的 TCP 传输器是性能最优的选择。

```php
<?php

declare(strict_types=1);

use kuiper\rpc\transporter\SwooleCoroutineTcpTransporter;
use kuiper\rpc\transporter\Endpoint;

$endpoint = new Endpoint('tcp', '192.168.1.100', 8080);
$transporter = new SwooleCoroutineTcpTransporter($endpoint);
```

### 协程环境使用

```php
<?php

declare(strict_types=1);

use Swoole\Coroutine;
use kuiper\rpc\client\RpcClient;
use kuiper\rpc\transporter\SwooleCoroutineTcpTransporter;

// 在协程容器中运行
Coroutine\run(function () {
    $endpoint = new Endpoint('tcp', 'user-service', 8080);
    $transporter = new SwooleCoroutineTcpTransporter($endpoint);

    $rpcClient = new RpcClient($transporter, $responseFactory);

    // 同步调用方式，内部是协程调度
    $user = $rpcClient->getUser(123);
});
```

### 并发调用

```php
<?php

declare(strict_types=1);

use Swoole\Coroutine;

Coroutine\run(function () use ($userService, $orderService, $paymentService) {
    // 并发调用多个服务
    $results = Coroutine\batch([
        fn() => $userService->getUser(1),
        fn() => $orderService->getOrder(100),
        fn() => $paymentService->getPayment(1000),
    ]);

    [$user, $order, $payment] = $results;

    // 处理结果
});
```

### 协程通道通信

```php
<?php

declare(strict_types=1);

use Swoole\Coroutine\Channel;

Coroutine\run(function () {
    $channel = new Channel(10);

    // 生产者
    Coroutine::create(function () use ($channel, $userService) {
        for ($i = 1; $i <= 10; $i++) {
            $user = $userService->getUser($i);
            $channel->push($user);
        }
        $channel->push(null); // 结束标记
    });

    // 消费者
    Coroutine::create(function () use ($channel) {
        while (true) {
            $user = $channel->pop();
            if (null === $user) {
                break;
            }
            // 处理用户数据
        }
    });
});
```

## 协程服务端

### 创建 RPC 服务端

```php
<?php

declare(strict_types=1);

namespace App\Server;

use kuiper\swoole\kernel\ServerKernel;
use kuiper\rpc\server\RpcServerRpcRequestHandler;

class UserServiceKernel extends ServerKernel
{
    protected function getDefaultServerConfig(): array
    {
        return [
            'server' => [
                'type' => 'rpc',
                'host' => '0.0.0.0',
                'port' => 8080,
                'settings' => [
                    'worker_num' => 4,
                    'max_request' => 10000,
                ],
            ],
        ];
    }

    protected function boot(): void
    {
        parent::boot();

        // 注册 RPC 服务
        $this->addRpcService(UserService::class);
    }
}
```

### 服务实现

```php
<?php

declare(strict_types=1);

namespace App\Service;

use kuiper\rpc\server\Service;

#[Service(name: 'user-service', version: '1.0')]
class UserService
{
    public function getUser(int $id): ?array
    {
        // 从数据库查询用户
        return [
            'id' => $id,
            'name' => 'John Doe',
            'email' => 'john@example.com',
        ];
    }

    public function createUser(array $data): int
    {
        // 创建用户
        return 123;
    }
}
```

### 启动服务

```php
<?php

declare(strict_types=1);

require_once __DIR__.'/vendor/autoload.php';

use App\Server\UserServiceKernel;

$kernel = new UserServiceKernel();
$kernel->run();
```

## 协程注意事项

### 1. 避免阻塞操作

```php
<?php

// 错误：阻塞 I/O
$data = file_get_contents('/path/to/file');

// 正确：使用协程 I/O
use Swoole\Coroutine\System;
$data = System::readFile('/path/to/file');
```

### 2. 不要在协程中使用 sleep

```php
<?php

// 错误：阻塞整个进程
sleep(1);

// 正确：只让当前协程睡眠
use Swoole\Coroutine;
Coroutine::sleep(1);
```

### 3. 避免使用全局状态

```php
<?php

// 错误：协程间共享状态
class UserCache
{
    private static array $cache = []; // 危险！
}

// 正确：使用协程容器上下文
use Swoole\Coroutine as Co;

Co::getContext()['cache'] = [];
```

### 4. 正确处理异常

```php
<?php

use Swoole\Coroutine;

Coroutine\run(function () {
    try {
        $result = $userService->getUser(123);
    } catch (\Throwable $e) {
        // 在协程中捕获异常
        error_log('Error in coroutine: '.$e->getMessage());
    }
});
```

## 性能优化

### 1. 连接池配置

```php
<?php

declare(strict_types=1);

use kuiper\swoole\pool\PoolFactory;

$poolFactory = new PoolFactory();

$pool = $poolFactory->createPool('rpc-pool', function () {
    $endpoint = new Endpoint('tcp', 'user-service', 8080);
    return new SwooleCoroutineTcpTransporter($endpoint);
}, [
    'min_connections' => 50,
    'max_connections' => 500,
    'connect_timeout' => 1.0,
    'wait_timeout' => 3.0,
]);
```

### 2. Worker 数量

```php
<?php

return [
    'settings' => [
        'worker_num' => swoole_cpu_num() * 2, // CPU 核心数的2倍
        'max_request' => 10000,                // 防止内存泄漏
        'max_coroutine' => 100000,             // 最大协程数
    ],
];
```

### 3. 启用协程钩子

```php
<?php

use Swoole\Runtime;

// 将所有阻塞 I/O 转为协程调度
Runtime::enableCoroutine(SWOOLE_HOOK_ALL);

// 现在 file_get_contents 等函数不会阻塞协程
$data = file_get_contents('http://example.com');
```

### 4. 批量并发调用

```php
<?php

use Swoole\Coroutine;

// 并发获取多个用户
Coroutine\run(function () use ($userService) {
    $ids = [1, 2, 3, 4, 5];

    $users = [];
    foreach ($ids as $id) {
        // 并发创建协程
        Coroutine::create(function () use ($userService, $id, &$users) {
            $users[$id] = $userService->getUser($id);
        });
    }

    // 等待所有协程完成
    Coroutine::waitFor(function () use ($ids, &$users) {
        return count($users) === count($ids);
    });
});
```

## 配置示例

### 应用配置

```php
<?php
// config/swoole.php

return [
    'server' => [
        'type' => 'rpc',
        'host' => '0.0.0.0',
        'port' => 8080,
        'settings' => [
            'worker_num' => 4,
            'task_worker_num' => 2,
            'max_request' => 10000,
            'max_coroutine' => 100000,
            'enable_coroutine' => true,
            'log_file' => runtime_path() . '/swoole.log',
            'log_level' => SWOOLE_LOG_INFO,
        ],
    ],
];
```

### 容器配置

```php
<?php
// src/container.php

return [
    'component_scan' => [
        'App\\Service',
        'App\\Client',
    ],
];
```

### RPC 服务配置

```php
<?php

declare(strict_types=1);

namespace App\Configuration;

use kuiper\di\attribute\Configuration;
use kuiper\di\attribute\Bean;
use kuiper\swoole\pool\PoolFactory;
use kuiper\rpc\transporter\{
    PooledTransporter,
    SwooleCoroutineTcpTransporter,
    Endpoint
};

#[Configuration]
class SwooleRpcConfiguration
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
            fn() => new SwooleCoroutineTcpTransporter(
                new Endpoint('tcp', 'user-service', 8080)
            ),
            [
                'min_connections' => 50,
                'max_connections' => 500,
            ]
        );

        return new PooledTransporter($pool);
    }
}
```

## 完整示例

### 微服务架构

```php
<?php

declare(strict_types=1);

namespace App;

use Swoole\Coroutine;
use App\Client\{
    UserServiceClient,
    OrderServiceClient,
    PaymentServiceClient
};

class OrderProcessor
{
    public function __construct(
        private readonly UserServiceClient $userService,
        private readonly OrderServiceClient $orderService,
        private readonly PaymentServiceClient $paymentService
    ) {
    }

    public function createOrder(int $userId, array $items): array
    {
        return Coroutine\run(function () use ($userId, $items) {
            // 并发调用多个服务
            $results = Coroutine\batch([
                // 1. 获取用户信息
                fn() => $this->userService->getUser($userId),

                // 2. 验证库存
                fn() => $this->orderService->checkInventory($items),

                // 3. 计算价格
                fn() => $this->orderService->calculatePrice($items),
            ]);

            [$user, $inventory, $price] = $results;

            if (!$user) {
                throw new \RuntimeException('User not found');
            }

            if (!$inventory['available']) {
                throw new \RuntimeException('Inventory not available');
            }

            // 4. 创建订单
            $order = $this->orderService->createOrder(
                $userId,
                $items,
                $price
            );

            // 5. 处理支付
            $payment = $this->paymentService->processPayment(
                $order['id'],
                $price
            );

            return [
                'order' => $order,
                'payment' => $payment,
            ];
        });
    }
}
```

### 高并发处理

```php
<?php

declare(strict_types=1);

namespace App\Worker;

use Swoole\Coroutine;
use Swoole\Coroutine\Channel;
use App\Client\UserServiceClient;

class UserBatchProcessor
{
    public function __construct(
        private readonly UserServiceClient $userService
    ) {
    }

    public function processBatch(array $userIds, int $concurrency = 10): array
    {
        return Coroutine\run(function () use ($userIds, $concurrency) {
            $channel = new Channel($concurrency);
            $resultChannel = new Channel(count($userIds));

            // 启动多个工作协程
            for ($i = 0; $i < $concurrency; $i++) {
                Coroutine::create(function () use ($channel, $resultChannel) {
                    while (true) {
                        $userId = $channel->pop();
                        if (false === $userId) {
                            break;
                        }

                        try {
                            $user = $this->userService->getUser($userId);
                            $resultChannel->push([
                                'user_id' => $userId,
                                'success' => true,
                                'data' => $user,
                            ]);
                        } catch (\Throwable $e) {
                            $resultChannel->push([
                                'user_id' => $userId,
                                'success' => false,
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }
                });
            }

            // 投放任务
            foreach ($userIds as $userId) {
                $channel->push($userId);
            }

            // 发送结束信号
            for ($i = 0; $i < $concurrency; $i++) {
                $channel->push(false);
            }

            // 收集结果
            $results = [];
            for ($i = 0; $i < count($userIds); $i++) {
                $results[] = $resultChannel->pop();
            }

            return $results;
        });
    }
}
```

## 调试和监控

### 协程跟踪

```php
<?php

use Swoole\Coroutine;

Coroutine\run(function () {
    Coroutine::create(function () {
        echo "Coroutine 1\n";
        echo "CID: ".Coroutine::getCid()."\n";
        echo "Parent CID: ".Coroutine::getPcid()."\n";
    });

    Coroutine::create(function () {
        echo "Coroutine 2\n";
        echo "CID: ".Coroutine::getCid()."\n";
    });
});
```

### 性能监控

```php
<?php

declare(strict_types=1);

namespace App\Monitor;

use Swoole\Coroutine;

class CoroutineMonitor
{
    public static function getStats(): array
    {
        return [
            'coroutines' => Coroutine::stats(),
            'existing' => Coroutine::stats()['coroutine_num'],
            'peak' => Coroutine::stats()['coroutine_peak_num'],
        ];
    }
}
```

### 日志记录

```php
<?php

declare(strict_types=1);

namespace App\Middleware;

use kuiper\rpc\middleware\MiddlewareInterface;

class CoroutineLoggingMiddleware implements MiddlewareInterface
{
    public function process(
        RpcRequestInterface $request,
        RpcRequestHandlerInterface $handler
    ): RpcResponseInterface {
        $cid = \Swoole\Coroutine::getCid();

        $this->logger->info('RPC request', [
            'coroutine_id' => $cid,
            'service' => $request->getRpcMethod()->getServiceLocator()->getName(),
        ]);

        return $handler->handle($request);
    }
}
```

## 最佳实践

### 1. 使用连接池

始终在 Swoole 环境中使用连接池，避免频繁创建连接。

### 2. 控制并发数量

虽然协程很轻量，但也要控制并发数量，避免资源耗尽。

### 3. 合理设置超时

为每个 RPC 调用设置合理的超时时间，避免协程长时间阻塞。

### 4. 使用协程容器

利用 Swoole\Coroutine\run() 创建协程容器，便于管理协程生命周期。

### 5. 避免全局变量

不要使用全局变量存储状态，使用协程上下文代替。

## 相关文档

- [传输器](./transporters.md) - 各种传输器配置
- [连接池](./connection-pool.md) - 连接池详细配置
- [测试](./testing.md) - 测试 Swoole 应用
