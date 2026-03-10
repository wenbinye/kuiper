# RPC 模块

RPC 模块提供了高性能的远程过程调用（RPC）框架，支持多种传输协议和中间件，让微服务之间的通信变得简单高效。

## 特性

- **多种传输器支持**：HTTP、TCP Socket、Swoole TCP、Swoole 协程 TCP
- **灵活的中间件机制**：重试、熔断、服务发现、参数规范化等
- **服务发现集成**：支持内存、DNS、链式、缓存等多种服务解析器
- **连接池管理**：内置连接池支持，提高资源利用率
- **Swoole 协程支持**：原生支持 Swoole 协程，实现高并发性能
- **负载均衡**：轮询、随机、权重等多种负载均衡算法
- **PHP 8 Attribute**：基于属性注解的配置方式

## 架构

RPC 模块采用分层架构设计：

```
┌─────────────────────────────────────────────────────────────┐
│                        RPC Client                            │
│  ┌────────────────────────────────────────────────────────┐ │
│  │              Middleware Stack                          │ │
│  │  ┌─────────┐ ┌──────────┐ ┌──────────┐ ┌──────────┐   │ │
│  │  │  Retry  │ │  Circuit │ │ Service  │ │ Normalize│   │ │
│  │  │         │ │ Breaker  │ │Discovery │ │Arguments │   │ │
│  │  └─────────┘ └──────────┘ └──────────┘ └──────────┘   │ │
│  └────────────────────────────────────────────────────────┘ │
│                          ↓                                   │
│                     Transporter                             │
│  ┌──────────┐ ┌────────┐ ┌─────────┐ ┌─────────────┐      │
│  │  Guzzle  │ │ Socket │ │ Swoole  │ │ Swoole      │      │
│  │    HTTP  │ │   TCP  │ │   TCP   │ │  Coroutine  │      │
│  └──────────┘ └────────┘ └─────────┘ └─────────────┘      │
└─────────────────────────────────────────────────────────────┘
```

### 核心组件

- **RpcClient**：RPC 客户端，负责发送请求和接收响应
- **Transporter**：传输器，负责底层通信
- **Middleware**：中间件，处理请求和响应的横切关注点
- **ServiceResolver**：服务解析器，实现服务发现
- **ConnectionPool**：连接池，管理复用连接

## 快速开始

### 1. 定义服务接口

```php
<?php

declare(strict_types=1);

namespace App\Service;

interface UserService
{
    public function getUser(int $id): ?array;

    public function createUser(array $data): int;
}
```

### 2. 创建 RPC 客户端

```php
<?php

declare(strict_types=1);

use kuiper\rpc\client\RpcClient;
use kuiper\rpc\transporter\GuzzleHttpTransporter;
use GuzzleHttp\Client;

// 创建传输器
$httpClient = new Client(['base_uri' => 'http://user-service:8080']);
$transporter = new GuzzleHttpTransporter($httpClient);

// 创建 RPC 客户端
$responseFactory = new RpcResponseFactory();
$rpcClient = new RpcClient($transporter, $responseFactory);
```

### 3. 使用属性注解

```php
<?php

declare(strict_types=1);

use kuiper\rpc\attribute\RpcClient;
use kuiper\di\attribute\Component;

#[RpcClient(service: 'user-service', endpoint: 'http://user-service:8080')]
#[Component]
class UserServiceClient
{
    public function getUser(int $id): ?array
    {
        // RPC 调用
    }
}
```

### 4. 配置容器

```php
<?php
// src/container.php

return [
    'component_scan' => [
        'App\\Service',
    ],
];
```

## 文档导航

- [客户端使用](./client.md) - RPC 客户端的详细使用指南
- [传输器](./transporters.md) - 各种传输器的配置和使用
- [中间件](./middleware.md) - 中间件的使用和自定义
- [服务发现](./service-discovery.md) - 服务发现集成和配置
- [连接池](./connection-pool.md) - 连接池配置和最佳实践
- [Swoole 集成](./swoole-integration.md) - Swoole 协程集成指南
- [测试](./testing.md) - RPC 模块的测试方法

## 性能对比

不同传输器在不同场景下的性能特点：

| 传输器 | 并发性能 | 延迟 | 适用场景 |
|--------|----------|------|----------|
| GuzzleHttp | 中 | 中 | 通用 HTTP 服务 |
| SocketTcp | 高 | 低 | 内网 TCP 服务 |
| SwooleTcp | 很高 | 很低 | Swoole 环境 |
| SwooleCoroutine | 极高 | 极低 | Swoole 协程环境 |

## 最佳实践

### 1. 选择合适的传输器

- **开发环境**：使用 GuzzleHttpTransporter，简单易用
- **生产环境（传统 PHP-FPM）**：使用 SocketTcpTransporter
- **生产环境（Swoole）**：使用 SwooleCoroutineTcpTransporter

### 2. 配置中间件

始终配置重试和熔断中间件，提高服务可用性：

```php
<?php

use kuiper\rpc\attribute\Retry;
use kuiper\rpc\attribute\CircuitBreaker;

#[Retry]
#[CircuitBreaker]
class OrderServiceClient
{
    // ...
}
```

### 3. 使用服务发现

在微服务架构中，使用服务发现而不是硬编码地址：

```php
<?php

use kuiper\rpc\servicediscovery\InMemoryServiceResolver;

$serviceResolver = InMemoryServiceResolver::create([
    'user-service' => 'tcp://user-service-1:8080,tcp://user-service-2:8080',
]);
```

### 4. 启用连接池

在生产环境中使用连接池提高性能：

```php
<?php

use kuiper\swoole\pool\PoolFactory;
use kuiper\rpc\transporter\PooledTransporter;

$pool = $poolFactory->createPool('tcp-pool', fn () => new SocketTcpTransporter($endpoint));
$transporter = new PooledTransporter($pool);
```

## 下一步

- 阅读[客户端使用](./client.md)了解如何创建和使用 RPC 客户端
- 查看[传输器](./transporters.md)选择适合你场景的传输方式
- 了解[中间件](./middleware.md)实现重试、熔断等功能
