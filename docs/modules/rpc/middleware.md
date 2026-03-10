# RPC 中间件

RPC 中间件提供了一种灵活的方式来处理 RPC 请求和响应的横切关注点，如重试、熔断、服务发现等。中间件可以链式组合，实现复杂的功能。

## 中间件概述

中间件实现了 `MiddlewareInterface` 接口，在请求发送前和响应返回后执行处理逻辑。

### 中间件接口

```php
namespace kuiper\rpc\middleware;

interface MiddlewareInterface
{
    /**
     * 处理请求
     *
     * @param RpcRequestInterface $request RPC 请求
     * @param RpcRequestHandlerInterface $handler 下一个处理器
     * @return RpcResponseInterface RPC 响应
     */
    public function process(
        RpcRequestInterface $request,
        RpcRequestHandlerInterface $handler
    ): RpcResponseInterface;
}
```

### 执行流程

```
请求 → 中间件1 → 中间件2 → 中间件3 → ... → 传输器
       ←         ←         ←         ←
响应 ← 中间件1 ← 中间件2 ← 中间件3 ← ...
```

## 内置中间件

### RetryMiddleware

自动重试中间件，在请求失败时按照配置进行重试。

#### 特性

- 可配置重试次数
- 支持重试间隔
- 可指定忽略的异常
- 指数退避策略
- 基于响应状态码重试

#### 属性使用

```php
<?php

declare(strict_types=1);

use kuiper\rpc\attribute\Retry;
use kuiper\rpc\attribute\RpcClient;
use kuiper\di\attribute\Component;

#[RpcClient(service: 'user-service')]
#[Retry(maxRetries: 3, waitDuration: 100)]
#[Component]
class UserServiceClient
{
    // ...
}
```

#### 配置选项

```php
<?php
// config/resilience.php

use kuiper\resilience\ResilienceConfiguration;

return [
    'application' => [
        'client' => [
            'retry' => [
                // 全局配置
                'default' => [
                    'max_retries' => 3,
                    'wait_duration' => 100, // 毫秒
                    'ignore_exceptions' => [
                        \InvalidArgumentException::class,
                    ],
                ],
                // 服务特定配置
                UserServiceClient::class => [
                    'max_retries' => 5,
                    'wait_duration' => 200,
                ],
            ],
        ],
    ],
];
```

#### 适用场景

- 网络不稳定的环境
- 可能临时故障的服务
- 需要最终一致性的操作

### CircuitBreakerMiddleware

熔断器中间件，防止级联故障。

#### 特性

- 自动熔断
- 半开状态测试
- 可配置的熔断阈值
- 自动恢复
- 基于失败率或慢调用率熔断

#### 属性使用

```php
<?php

declare(strict_types=1);

use kuiper\rpc\attribute\CircuitBreaker;
use kuiper\rpc\attribute\RpcClient;
use kuiper\di\attribute\Component;

#[RpcClient(service: 'payment-service')]
#[CircuitBreaker(
    failureRateThreshold: 50,
    slidingWindowSize: 100,
    waitDurationInOpenState: 60000
)]
#[Component]
class PaymentServiceClient
{
    // ...
}
```

#### 配置选项

```php
<?php
// config/resilience.php

return [
    'application' => [
        'client' => [
            'circuit_breaker' => [
                'default' => [
                    'failure_rate_threshold' => 50,      // 失败率阈值（%）
                    'sliding_window_size' => 100,        // 滑动窗口大小
                    'wait_duration_in_open_state' => 60000, // 熔断持续时间（毫秒）
                    'permitted_number_of_calls_in_half_open_state' => 10, // 半开状态允许调用数
                ],
                PaymentServiceClient::class => [
                    'failure_rate_threshold' => 30,
                    'sliding_window_size' => 200,
                ],
            ],
        ],
    ],
];
```

#### 熔断状态

1. **关闭（CLOSED）**：正常请求状态
2. **打开（OPEN）**：熔断状态，直接返回错误
3. **半开（HALF_OPEN）**：测试恢复状态

#### 适用场景

- 保护关键服务
- 防止雪崩效应
- 依赖不稳定的第三方服务

### ServiceDiscoveryMiddleware

服务发现中间件，自动解析服务地址。

#### 特性

- 支持多种服务解析器
- 负载均衡
- 服务地址缓存
- 自动故障剔除
- 多种负载均衡算法

#### 负载均衡算法

```php
<?php

use kuiper\rpc\servicediscovery\loadbalance\LoadBalanceAlgorithm;

// 轮询
LoadBalanceAlgorithm::ROUND_ROBIN

// 随机
LoadBalanceAlgorithm::RANDOM

// 相等权重
LoadBalanceAlgorithm::EQUALITY
```

#### 配置示例

```php
<?php
// config/services.php

use kuiper\rpc\servicediscovery\InMemoryServiceResolver;

return [
    ServiceResolverInterface::class => InMemoryServiceResolver::create([
        'user-service' => 'tcp://user-service-1:8080,tcp://user-service-2:8080,tcp://user-service-3:8080',
        'order-service' => 'tcp://order-service-1:8080,tcp://order-service-2:8080',
    ]),
];
```

### NormalizeArgumentsMiddleware

参数规范化中间件，确保请求参数格式正确。

#### 特性

- 自动转换参数类型
- 处理可选参数
- 参数验证
- 数组参数规范化

#### 使用场景

- 需要严格参数校验的场景
- 参数类型转换
- 防止无效参数

### AddRequestRefererMiddleware

添加请求引用者中间件，在请求中添加调用者信息。

#### 特性

- 自动添加服务名称
- 添加调用链信息
- 便于追踪和调试

## 中间件顺序

中间件的执行顺序很重要，建议的顺序：

1. **CircuitBreaker**：首先检查熔断器
2. **Retry**：处理重试逻辑
3. **ServiceDiscovery**：解析服务地址
4. **NormalizeArguments**：规范化参数
5. **其他自定义中间件**

```php
<?php

declare(strict_types=1);

use kuiper\rpc\attribute\CircuitBreaker;
use kuiper\rpc\attribute\Retry;
use kuiper\rpc\attribute\RpcClient;

#[RpcClient(service: 'user-service')]
#[CircuitBreaker]      // 第1层：熔断器
#[Retry]                // 第2层：重试
#[Component]
class UserServiceClient
{
    // ...
}
```

## 自定义中间件

### 创建中间件

```php
<?php

declare(strict_types=1);

namespace App\Middleware;

use kuiper\rpc\middleware\MiddlewareInterface;
use kuiper\rpc\RpcRequestHandlerInterface;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponseInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class LoggingMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly LoggerInterface $logger = new NullLogger()
    ) {
    }

    public function process(
        RpcRequestInterface $request,
        RpcRequestHandlerInterface $handler
    ): RpcResponseInterface {
        $startTime = microtime(true);

        // 记录请求
        $this->logger->info('RPC request', [
            'service' => $request->getRpcMethod()->getServiceLocator()->getName(),
            'method' => $request->getRpcMethod()->getMethodName(),
            'params' => $request->getRpcMethod()->getParameters(),
        ]);

        try {
            $response = $handler->handle($request);

            // 记录响应
            $duration = (microtime(true) - $startTime) * 1000;
            $this->logger->info('RPC response', [
                'duration' => round($duration, 2),
                'result' => $response->getResult(),
            ]);

            return $response;
        } catch (\Throwable $e) {
            // 记录异常
            $duration = (microtime(true) - $startTime) * 1000;
            $this->logger->error('RPC error', [
                'duration' => round($duration, 2),
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
```

### 注册中间件

```php
<?php

declare(strict_types=1);

namespace App\Configuration;

use kuiper\di\attribute\Configuration;
use kuiper\di\attribute\Bean;
use App\Middleware\LoggingMiddleware;

#[Configuration]
class MiddlewareConfiguration
{
    #[Bean]
    public function loggingMiddleware(): LoggingMiddleware
    {
        return new LoggingMiddleware();
    }
}
```

### 使用自定义中间件

```php
<?php

declare(strict_types=1);

namespace App\Attribute;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
class Logging extends \kuiper\rpc\middleware\AbstractMiddlewareFactory
{
    public function create(\Psr\Container\ContainerInterface $container): \kuiper\rpc\middleware\MiddlewareInterface
    {
        return $container->get(\App\Middleware\LoggingMiddleware::class);
    }
}

// 使用
#[RpcClient(service: 'user-service')]
#[Logging]
#[Component]
class UserServiceClient
{
    // ...
}
```

## 完整示例

### 配置类

```php
<?php

declare(strict_types=1);

namespace App\Configuration;

use kuiper\di\attribute\Configuration;
use kuiper\di\attribute\Bean;
use kuiper\resilience\ResilienceConfiguration;

#[Configuration]
class RpcConfiguration extends ResilienceConfiguration
{
    public function __construct()
    {
        parent::__construct();

        // 配置重试
        $this->getRetryConfiguration()
            ->setDefaultMaxRetries(3)
            ->setDefaultWaitDuration(100);

        // 配置熔断器
        $this->getCircuitBreakerConfiguration()
            ->setFailureRateThreshold(50)
            ->setSlidingWindowSize(100)
            ->setWaitDurationInOpenState(60000);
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
#[CircuitBreaker(failureRateThreshold: 50)]
#[Component]
class UserServiceClient
{
    public function getUser(int $id): ?array
    {
        // ...
    }

    public function createUser(array $data): int
    {
        // ...
    }
}

#[RpcClient(service: 'order-service', version: '2.0')]
#[Retry(maxRetries: 5, waitDuration: 200)]
#[CircuitBreaker(failureRateThreshold: 30)]
#[Component]
class OrderServiceClient
{
    public function createOrder(int $userId, array $items): array
    {
        // ...
    }
}
```

## 最佳实践

### 1. 始终配置重试和熔断

```php
#[Retry]
#[CircuitBreaker]
class ServiceClient
{
    // ...
}
```

### 2. 根据服务特性调整参数

```php
// 重要服务：更多重试次数
#[Retry(maxRetries: 5)]
class PaymentServiceClient
{
    // ...
}

// 非关键服务：较少重试次数
#[Retry(maxRetries: 1)]
class NotificationServiceClient
{
    // ...
}
```

### 3. 使用自定义中间件记录日志

```php
#[Logging]
#[Retry]
#[CircuitBreaker]
class ServiceClient
{
    // ...
}
```

### 4. 避免过度重试

```php
// 幂等操作可以重试
#[Retry]
class QueryServiceClient
{
    // ...
}

// 非幂等操作需要谨慎
#[Retry(maxRetries: 0)]
class CreateOrderServiceClient
{
    // ...
}
```

### 5. 监控中间件指标

```php
<?php

use kuiper\resilience\retry\RetryFactory;
use kuiper\resilience\circuitbreaker\CircuitBreakerFactory;

// 获取重试指标
$retryFactory = $container->get(RetryFactory::class);
$retry = $retryFactory->get('user-service');
$metrics = $retry->getMetrics();

// 获取熔断器状态
$circuitBreakerFactory = $container->get(CircuitBreakerFactory::class);
$circuitBreaker = $circuitBreakerFactory->get('user-service');
$state = $circuitBreaker->getState();
```

## 相关文档

- [客户端使用](./client.md) - RPC 客户端配置
- [服务发现](./service-discovery.md) - 服务发现中间件详细说明
- [测试](./testing.md) - 测试中间件行为
