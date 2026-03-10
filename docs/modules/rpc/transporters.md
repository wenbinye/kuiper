# 传输器

传输器（Transporter）是 RPC 框架的底层通信组件，负责客户端与服务端之间的数据传输。Kuiper RPC 提供了多种传输器实现，支持不同的通信协议和场景。

## 传输器接口

所有传输器都实现 `TransporterInterface` 接口：

```php
namespace kuiper\rpc\transporter;

interface TransporterInterface extends Closable
{
    /**
     * 创建会话
     *
     * @throws CommunicationException
     * @throws InvalidRequestException
     */
    public function createSession(RequestInterface $request): SessionInterface;

    /**
     * 关闭传输器
     */
    public function close(): void;
}
```

## GuzzleHttpTransporter

基于 Guzzle HTTP 客户端的传输器，适用于标准的 HTTP/HTTPS 通信。

### 特点

- 支持 HTTP/1.1 和 HTTP/2
- 自动处理连接池
- 支持 PSR-7 请求/响应
- 适用于 RESTful 风格的 RPC 服务
- 跨平台兼容性好

### 使用示例

```php
<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use kuiper\rpc\transporter\GuzzleHttpTransporter;

// 创建 Guzzle 客户端
$httpClient = new Client([
    'base_uri' => 'http://user-service:8080',
    'timeout' => 30,
    'connect_timeout' => 5,
    'verify' => false, // 开发环境可禁用 SSL 验证
]);

// 创建传输器
$transporter = new GuzzleHttpTransporter($httpClient);
```

### 配置选项

```php
$httpClient = new Client([
    // 基础 URI
    'base_uri' => 'http://api.example.com',

    // 请求超时（秒）
    'timeout' => 30,

    // 连接超时（秒）
    'connect_timeout' => 5,

    // 代理设置
    'proxy' => 'tcp://localhost:8125',

    // SSL 验证
    'verify' => true,

    // 重试次数
    'max_retries' => 3,

    // HTTP 版本
    'version' => '2.0',
]);
```

### 适用场景

- 调用 RESTful API
- 跨网络调用（公网）
- 需要代理支持的场景
- 开发和测试环境

## SocketTcpTransporter

基于 PHP Socket 扩展的 TCP 传输器，适用于高性能的内网通信。

### 特点

- 纯 PHP 实现，无需扩展
- 低延迟，高吞吐量
- 适合内网通信
- 支持自定义协议
- 比 HTTP 更高效

### 使用示例

```php
<?php

declare(strict_types=1);

use kuiper\rpc\transporter\SocketTcpTransporter;
use kuiper\rpc\transporter\Endpoint;

// 创建端点
$endpoint = new Endpoint(
    'tcp',              // 协议类型
    '192.168.1.100',    // 主机地址
    8080,               // 端口
    5.0,                // 连接超时（秒）
    30.0                // 接收超时（秒）
);

// 创建传输器
$transporter = new SocketTcpTransporter($endpoint);
```

### Endpoint 配置

```php
use kuiper\rpc\transporter\Endpoint;

$endpoint = new Endpoint(
    $type,           // string: 协议类型 'tcp', 'udp'
    $host,           // string: 主机地址
    $port,           // int: 端口号
    $timeout,        // float: 连接超时（可选）
    $receiveTimeout, // float: 接收超时（可选）
    $options         // array: 额外选项（可选）
);

// 带权重配置的端点
$endpoint = new Endpoint(
    'tcp',
    '192.168.1.100',
    8080,
    5.0,
    30.0,
    ['weight' => 100] // 用于负载均衡
);
```

### 适用场景

- 内网微服务通信
- 需要高性能的场景
- 自定义协议通信
- PHP-FPM 环境

## SwooleTcpTransporter

基于 Swoole Server 的 TCP 传输器，适用于 Swoole 环境。

### 特点

- 利用 Swoole 的事件循环
- 支持长连接
- 高并发性能
- 异步非阻塞 I/O

### 使用示例

```php
<?php

declare(strict_types=1);

use kuiper\rpc\transporter\SwooleTcpTransporter;
use kuiper\rpc\transporter\Endpoint;

$endpoint = new Endpoint('tcp', '192.168.1.100', 8080);
$transporter = new SwooleTcpTransporter($endpoint);
```

### 适用场景

- Swoole Server 环境
- 需要长连接的场景
- 高并发服务

## SwooleCoroutineTcpTransporter

基于 Swoole 协程的 TCP 传输器，提供最佳的并发性能。

### 特点

- 基于 Swoole 协程
- 同步写法，异步执行
- 极高的并发性能
- 低资源消耗
- 自动协程切换

### 使用示例

```php
<?php

declare(strict_types=1);

use kuiper\rpc\transporter\SwooleCoroutineTcpTransporter;
use kuiper\rpc\transporter\Endpoint;

$endpoint = new Endpoint('tcp', '192.168.1.100', 8080);
$transporter = new SwooleCoroutineTcpTransporter($endpoint);
```

### 协程环境示例

```php
<?php

declare(strict_types=1);

use Swoole\Coroutine;
use kuiper\rpc\client\RpcClient;
use kuiper\rpc\transporter\SwooleCoroutineTcpTransporter;

// 在协程环境中使用
Coroutine\run(function () {
    $endpoint = new Endpoint('tcp', 'user-service', 8080);
    $transporter = new SwooleCoroutineTcpTransporter($endpoint);

    $rpcClient = new RpcClient($transporter, $responseFactory);

    // 并发调用多个服务
    $results = Coroutine\batch([
        function () use ($rpcClient) {
            return $rpcClient->getUser(1);
        },
        function () use ($rpcClient) {
            return $rpcClient->getUser(2);
        },
        function () use ($rpcClient) {
            return $rpcClient->getUser(3);
        },
    ]);

    print_r($results);
});
```

### 适用场景

- Swoole 协程环境
- 高并发微服务
- 需要并行调用多个服务
- 对性能要求极高的场景

## 传输器选择指南

### 性能对比

| 传输器 | QPS | 平均延迟 | 并发能力 | CPU 使用 | 内存使用 |
|--------|-----|----------|----------|----------|----------|
| GuzzleHttp | ~1000 | ~10ms | 中 | 中 | 中 |
| SocketTcp | ~5000 | ~2ms | 中高 | 低 | 低 |
| SwooleTcp | ~10000 | ~1ms | 高 | 中 | 中 |
| SwooleCoroutine | ~50000 | ~0.5ms | 极高 | 低 | 低 |

### 选择建议

#### 开发环境

```php
// 使用 GuzzleHttpTransporter，简单易用，易于调试
$transporter = new GuzzleHttpTransporter($httpClient);
```

#### 生产环境（PHP-FPM）

```php
// 使用 SocketTcpTransporter，性能好，资源占用低
$transporter = new SocketTcpTransporter($endpoint);
```

#### 生产环境（Swoole 常规）

```php
// 使用 SwooleTcpTransporter，利用 Swoole 优势
$transporter = new SwooleTcpTransporter($endpoint);
```

#### 生产环境（Swoole 协程）

```php
// 使用 SwooleCoroutineTcpTransporter，获得最佳性能
$transporter = new SwooleCoroutineTcpTransporter($endpoint);
```

## 传输器配置

### 环境变量配置

```php
<?php
// config/transports.php

return [
    'user_service' => [
        'type' => 'tcp',
        'host' => getenv('USER_SERVICE_HOST') ?: 'localhost',
        'port' => (int) (getenv('USER_SERVICE_PORT') ?: 8080),
        'timeout' => 5.0,
        'receive_timeout' => 30.0,
    ],
];
```

### 多服务配置

```php
<?php

use kuiper\rpc\transporter\Endpoint;

$endpoints = [
    'user-service' => new Endpoint('tcp', 'user-service-1', 8080),
    'order-service' => new Endpoint('tcp', 'order-service-1', 8080),
    'payment-service' => new Endpoint('tcp', 'payment-service-1', 8080),
];
```

## 性能优化

### 1. 使用连接池

```php
<?php

use kuiper\swoole\pool\PoolFactory;
use kuiper\rpc\transporter\PooledTransporter;

$poolFactory = new PoolFactory();

$pool = $poolFactory->createPool('tcp-pool', function () {
    return new SocketTcpTransporter($endpoint);
}, [
    'min_connections' => 5,
    'max_connections' => 100,
]);

$transporter = new PooledTransporter($pool);
```

### 2. 调整超时时间

```php
// 根据实际网络情况调整超时时间
$endpoint = new Endpoint(
    'tcp',
    '192.168.1.100',
    8080,
    2.0,   // 连接超时：内网可短一些
    10.0   // 接收超时：根据业务逻辑调整
);
```

### 3. 启用 Keep-Alive

```php
// HTTP 传输器启用 Keep-Alive
$httpClient = new Client([
    'headers' => [
        'Connection' => 'keep-alive',
    ],
]);
```

### 4. 批量调用（协程环境）

```php
// 使用协程并行调用
Coroutine\batch([
    fn() => $service1->call(),
    fn() => $service2->call(),
    fn() => $service3->call(),
]);
```

## 错误处理

### 连接错误

```php
<?php

use kuiper\rpc\exception\ConnectFailedException;
use kuiper\rpc\exception\ConnectionException;

try {
    $response = $rpcClient->handle($request);
} catch (ConnectFailedException $e) {
    // 连接失败，检查服务是否可用
    error_log('Service unavailable: '.$e->getMessage());
} catch (ConnectionException $e) {
    // 连接异常
    error_log('Connection error: '.$e->getMessage());
}
```

### 超时处理

```php
<?php

use kuiper\rpc\exception\TimedOutException;

try {
    $response = $rpcClient->handle($request);
} catch (TimedOutException $e) {
    // 请求超时，可以重试或返回默认值
    error_log('Request timeout: '.$e->getMessage());
}
```

## 完整示例

### 配置类

```php
<?php

declare(strict_types=1);

namespace App\Rpc;

use kuiper\di\attribute\Configuration;
use kuiper\di\attribute\Bean;
use GuzzleHttp\Client;
use kuiper\rpc\transporter\{
    GuzzleHttpTransporter,
    SocketTcpTransporter,
    SwooleCoroutineTcpTransporter,
    Endpoint
};

#[Configuration]
class RpcTransporterConfiguration
{
    #[Bean('user-service.transporter')]
    public function userServiceTransporter(): GuzzleHttpTransporter
    {
        $client = new Client([
            'base_uri' => getenv('USER_SERVICE_ENDPOINT'),
            'timeout' => 30,
        ]);

        return new GuzzleHttpTransporter($client);
    }

    #[Bean('order-service.transporter')]
    public function orderServiceTransporter(): SocketTcpTransporter
    {
        $endpoint = new Endpoint(
            'tcp',
            getenv('ORDER_SERVICE_HOST'),
            (int) getenv('ORDER_SERVICE_PORT'),
            5.0,
            30.0
        );

        return new SocketTcpTransporter($endpoint);
    }

    #[Bean('payment-service.transporter')]
    public function paymentServiceTransporter(): SwooleCoroutineTcpTransporter
    {
        $endpoint = new Endpoint(
            'tcp',
            getenv('PAYMENT_SERVICE_HOST'),
            (int) getenv('PAYMENT_SERVICE_PORT')
        );

        return new SwooleCoroutineTcpTransporter($endpoint);
    }
}
```

### 使用配置的传输器

```php
<?php

declare(strict_types=1);

namespace App\Client;

use kuiper\rpc\attribute\RpcClient;
use kuiper\di\attribute\Component;

#[RpcClient(service: 'user-service', endpoint: 'http://user-service:8080')]
#[Component]
class UserServiceClient
{
    // 使用 GuzzleHttpTransporter
}

#[RpcClient(service: 'order-service', endpoint: 'tcp://order-service:8080')]
#[Component]
class OrderServiceClient
{
    // 使用 SocketTcpTransporter
}

#[RpcClient(service: 'payment-service', endpoint: 'tcp://payment-service:8080')]
#[Component]
class PaymentServiceClient
{
    // 使用 SwooleCoroutineTcpTransporter
}
```

## 相关文档

- [客户端使用](./client.md) - 了解如何创建 RPC 客户端
- [连接池](./connection-pool.md) - 使用连接池提高性能
- [Swoole 集成](./swoole-integration.md) - Swoole 环境的完整配置
