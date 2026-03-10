# RPC 客户端

RPC 客户端是发起远程调用的核心组件。本章节介绍如何创建和配置 RPC 客户端，以及如何使用 `#[RpcClient]` 属性简化客户端配置。

## RpcClient 概述

`RpcClient` 是 RPC 框架的核心客户端类，负责：

- 创建 RPC 请求会话
- 发送请求到远程服务
- 接收并解析响应
- 管理传输器生命周期
- 处理中间件链

### 类结构

```php
namespace kuiper\rpc\client;

class RpcClient implements RpcRequestHandlerInterface, Closable
{
    public function __construct(
        private readonly TransporterInterface $transporter,
        private readonly RpcResponseFactoryInterface $responseFactory
    ) {}

    public function handle(RpcRequestInterface $request): RpcResponseInterface;
    public function close(): void;
}
```

## 创建 RPC 客户端

### 基本创建方式

```php
<?php

declare(strict_types=1);

use kuiper\rpc\client\RpcClient;
use kuiper\rpc\client\RpcResponseFactory;
use kuiper\rpc\transporter\GuzzleHttpTransporter;
use GuzzleHttp\Client;

// 创建 HTTP 客户端
$httpClient = new Client([
    'base_uri' => 'http://user-service:8080',
    'timeout' => 30,
]);

// 创建传输器
$transporter = new GuzzleHttpTransporter($httpClient);

// 创建响应工厂
$responseFactory = new RpcResponseFactory();

// 创建 RPC 客户端
$rpcClient = new RpcClient($transporter, $responseFactory);
```

### 使用 TCP 传输器

```php
<?php

declare(strict_types=1);

use kuiper\rpc\client\RpcClient;
use kuiper\rpc\transporter\SocketTcpTransporter;
use kuiper\rpc\transporter\Endpoint;

// 创建 TCP 端点
$endpoint = new Endpoint(
    'tcp',           // 协议
    '192.168.1.100', // 主机
    8080,            // 端口
    5.0,             // 连接超时
    30.0             // 接收超时
);

// 创建 TCP 传输器
$transporter = new SocketTcpTransporter($endpoint);

// 创建 RPC 客户端
$rpcClient = new RpcClient($transporter, $responseFactory);
```

### 使用连接池

```php
<?php

declare(strict_types=1);

use kuiper\swoole\pool\PoolFactory;
use kuiper\rpc\transporter\PooledTransporter;

// 创建连接池
$poolFactory = new PoolFactory();
$pool = $poolFactory->createPool('tcp-pool', function () use ($endpoint) {
    return new SocketTcpTransporter($endpoint);
});

// 使用连接池传输器
$transporter = new PooledTransporter($pool);
$rpcClient = new RpcClient($transporter, $responseFactory);
```

## RPC 调用

### 同步调用

```php
<?php

declare(strict_types=1);

use kuiper\rpc\client\RpcRequestFactory;
use kuiper\rpc\message\ServiceLocator;

// 创建请求工厂
$requestFactory = new RpcRequestFactory();

// 创建 RPC 请求
$request = $requestFactory->createRequest(
    new ServiceLocator('user-service', '1.0'),
    'getUser',
    ['id' => 123]
);

// 发送请求
$response = $rpcClient->handle($request);

// 获取结果
$result = $response->getResult();
```

### 使用代理类

```php
<?php

declare(strict_types=1);

use kuiper\rpc\client\ProxyGenerator;
use kuiper\rpc\client\RpcExecutorFactory;

// 生成代理类
$generator = new ProxyGenerator();
$class = $generator->generate(UserService::class);
$class->eval();

// 创建执行器工厂
$executorFactory = new RpcExecutorFactory($requestFactory, $rpcClient);

// 创建代理实例
$className = $class->getClassName();
$userService = new $className($executorFactory);

// 像调用本地方法一样调用远程服务
$user = $userService->getUser(123);
```

## #[RpcClient] 属性

`#[RpcClient]` 属性用于标记 RPC 客户端类，简化配置。

### 属性参数

```php
#[\Attribute(\Attribute::TARGET_CLASS)]
class RpcClient extends Component
{
    public function __construct(
        private readonly string $service = '',      // 服务名称
        private readonly string $version = '',     // 服务版本
        private readonly string $ns = '',          // 命名空间
        private readonly string $protocol = '',    // 协议类型
        private readonly string $endpoint = '',    // 服务端点
        private readonly ?string $name = null      // Bean 名称
    ) {}
}
```

### 基本使用

```php
<?php

declare(strict_types=1);

namespace App\Client;

use kuiper\rpc\attribute\RpcClient;
use kuiper\di\attribute\Component;

#[RpcClient(
    service: 'user-service',
    version: '1.0',
    endpoint: 'http://user-service:8080'
)]
#[Component]
class UserServiceClient
{
    public function getUser(int $id): ?array
    {
        // 方法实现由代理生成
    }

    public function createUser(array $data): int
    {
        // 方法实现由代理生成
    }
}
```

### 注入到其他类

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use App\Client\UserServiceClient;
use kuiper\di\attribute\Inject;

class UserController
{
    #[Inject]
    private UserServiceClient $userService;

    public function show(int $id): array
    {
        return $this->userService->getUser($id);
    }
}
```

### 配置示例

```php
<?php
// config/services.php

use App\Client\UserServiceClient;

return [
    UserServiceClient::class => [
        'service' => 'user-service',
        'version' => '1.0',
        'endpoint' => getenv('USER_SERVICE_ENDPOINT') ?: 'http://localhost:8080',
    ],
];
```

## 完整示例：用户服务客户端

### 1. 定义服务接口

```php
<?php

declare(strict_types=1);

namespace App\Service;

interface UserServiceInterface
{
    public function getUser(int $id): ?array;

    /**
     * @return array[]
     */
    public function listUsers(int $page = 1, int $pageSize = 10): array;

    public function createUser(array $data): int;

    public function updateUser(int $id, array $data): bool;

    public function deleteUser(int $id): bool;
}
```

### 2. 创建 RPC 客户端实现

```php
<?php

declare(strict_types=1);

namespace App\Client;

use App\Service\UserServiceInterface;
use kuiper\rpc\attribute\RpcClient;
use kuiper\rpc\attribute\Retry;
use kuiper\rpc\attribute\CircuitBreaker;
use kuiper\di\attribute\Component;

#[RpcClient(
    service: 'user-service',
    version: '1.0',
    endpoint: 'tcp://user-service:8080',
    protocol: 'jsonrpc'
)]
#[Retry]
#[CircuitBreaker]
#[Component]
class UserServiceClient implements UserServiceInterface
{
    public function getUser(int $id): ?array
    {
        // 由代理生成实现
    }

    public function listUsers(int $page = 1, int $pageSize = 10): array
    {
        // 由代理生成实现
    }

    public function createUser(array $data): int
    {
        // 由代理生成实现
    }

    public function updateUser(int $id, array $data): bool
    {
        // 由代理生成实现
    }

    public function deleteUser(int $id): bool
    {
        // 由代理生成实现
    }
}
```

### 3. 配置容器

```php
<?php
// src/container.php

return [
    'component_scan' => [
        'App\\Client',
    ],
];
```

### 4. 在控制器中使用

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use App\Client\UserServiceClient;
use kuiper\web\attribute\Controller;
use kuiper\web\attribute\GetMapping;
use kuiper\web\attribute\PostMapping;
use kuiper\di\attribute\Inject;

#[Controller]
class UserController
{
    #[Inject]
    private UserServiceClient $userService;

    #[GetMapping('/users/{id}')]
    public function getUser(int $id): array
    {
        $user = $this->userService->getUser($id);

        if (null === $user) {
            return ['error' => 'User not found'], 404;
        }

        return $user;
    }

    #[GetMapping('/users')]
    public function listUsers(int $page = 1, int $pageSize = 10): array
    {
        return $this->userService->listUsers($page, $pageSize);
    }

    #[PostMapping('/users')]
    public function createUser(array $data): array
    {
        $id = $this->userService->createUser($data);

        return ['id' => $id], 201;
    }
}
```

## 完整示例：订单服务客户端

```php
<?php

declare(strict_types=1);

namespace App\Client;

use kuiper\rpc\attribute\RpcClient;
use kuiper\rpc\attribute\Retry;
use kuiper\rpc\attribute\CircuitBreaker;
use kuiper\di\attribute\Component;

#[RpcClient(
    service: 'order-service',
    version: '2.0',
    ns: 'Order',
    endpoint: 'tcp://order-service:8080'
)]
#[Retry(maxRetries: 3)]
#[CircuitBreaker]
#[Component]
class OrderServiceClient
{
    public function createOrder(int $userId, array $items): array
    {
        // 创建订单
    }

    public function getOrder(int $orderId): ?array
    {
        // 查询订单
    }

    public function cancelOrder(int $orderId): bool
    {
        // 取消订单
    }

    /**
     * @return array[]
     */
    public function listOrders(int $userId, string $status = null): array
    {
        // 查询订单列表
    }
}
```

## 错误处理

```php
<?php

declare(strict_types=1);

use kuiper\rpc\exception\ServerException;
use kuiper\rpc\exception\ClientException;
use kuiper\rpc\exception\TimedOutException;
use kuiper\rpc\exception\ConnectionException;

try {
    $response = $rpcClient->handle($request);
    $result = $response->getResult();
} catch (TimedOutException $e) {
    // 处理超时
    error_log('Request timed out: '.$e->getMessage());
} catch (ConnectionException $e) {
    // 处理连接错误
    error_log('Connection failed: '.$e->getMessage());
} catch (ServerException $e) {
    // 处理服务端错误
    error_log('Server error: '.$e->getMessage());
} catch (ClientException $e) {
    // 处理客户端错误
    error_log('Client error: '.$e->getMessage());
}
```

## 最佳实践

### 1. 使用接口抽象

定义服务接口，让客户端实现该接口：

```php
interface UserServiceInterface
{
    public function getUser(int $id): ?array;
}

#[RpcClient(service: 'user-service')]
class UserServiceClient implements UserServiceInterface
{
    // ...
}
```

### 2. 配置重试和熔断

为重要的服务配置重试和熔断：

```php
#[RpcClient(service: 'payment-service')]
#[Retry(maxRetries: 3, waitDuration: 100)]
#[CircuitBreaker]
class PaymentServiceClient
{
    // ...
}
```

### 3. 使用依赖注入

通过构造函数注入 RPC 客户端：

```php
class OrderController
{
    public function __construct(
        private readonly UserServiceClient $userService,
        private readonly PaymentServiceClient $paymentService
    ) {}
}
```

### 4. 环境配置

使用环境变量配置服务端点：

```php
#[RpcClient(
    service: 'user-service',
    endpoint: '%env(USER_SERVICE_ENDPOINT)%'
)]
class UserServiceClient
{
    // ...
}
```

### 5. 关闭客户端

在应用结束时关闭客户端释放资源：

```php
register_shutdown_function(function () use ($rpcClient) {
    $rpcClient->close();
});
```

## 相关文档

- [传输器](./transporters.md) - 了解各种传输器的使用
- [中间件](./middleware.md) - 配置重试、熔断等中间件
- [服务发现](./service-discovery.md) - 使用服务发现自动定位服务
