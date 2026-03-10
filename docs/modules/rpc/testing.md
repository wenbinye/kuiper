# RPC 测试

测试 RPC 服务和客户端是保证微服务质量的关键。本章节介绍如何使用 PHPUnit 测试 RPC 调用、Mock 传输器和中间件。

## 测试 RPC 客户端

### 基本测试

```php
<?php

declare(strict_types=1);

namespace App\Test\Client;

use PHPUnit\Framework\TestCase;
use kuiper\rpc\client\RpcClient;
use kuiper\rpc\client\RpcResponseFactory;
use kuiper\rpc\transporter\TransporterInterface;
use kuiper\rpc\transporter\SessionInterface;
use GuzzleHttp\Psr7\Response;

class UserServiceClientTest extends TestCase
{
    private RpcClient $rpcClient;
    private TransporterInterface $transporter;

    protected function setUp(): void
    {
        // 创建 Mock 传输器
        $this->transporter = $this->createMock(TransporterInterface::class);

        $this->rpcClient = new RpcClient(
            $this->transporter,
            new RpcResponseFactory()
        );
    }

    public function testGetUser(): void
    {
        // 准备测试数据
        $expectedUser = [
            'id' => 123,
            'name' => 'John Doe',
            'email' => 'john@example.com',
        ];

        // 设置 Mock 期望
        $session = $this->createMock(SessionInterface::class);
        $session->method('recv')
            ->willReturn(json_encode($expectedUser));

        $this->transporter->method('createSession')
            ->willReturn($session);

        // 执行测试
        $request = $this->createRequest('getUser', ['id' => 123]);
        $response = $this->rpcClient->handle($request);
        $user = $response->getResult();

        // 断言
        $this->assertEquals($expectedUser, $user);
    }
}
```

### 使用 Mockery

```php
<?php

declare(strict_types=1);

namespace App\Test\Client;

use PHPUnit\Framework\TestCase;
use kuiper\rpc\client\RpcClient;
use kuiper\rpc\client\RpcResponseFactory;
use kuiper\rpc\transporter\TransporterInterface;
use kuiper\rpc\transporter\SessionInterface;
use Mockery as m;

class OrderServiceClientTest extends TestCase
{
    protected function tearDown(): void
    {
        m::close();
    }

    public function testCreateOrder(): void
    {
        // 创建 Mock 对象
        $transporter = m::mock(TransporterInterface::class);
        $session = m::mock(SessionInterface::class);

        // 设置期望
        $session->shouldReceive('recv')
            ->once()
            ->andReturn(json_encode(['order_id' => 456]));

        $transporter->shouldReceive('createSession')
            ->once()
            ->andReturn($session);

        // 创建客户端
        $rpcClient = new RpcClient($transporter, new RpcResponseFactory());

        // 执行测试
        $request = $this->createRequest('createOrder', [
            'user_id' => 123,
            'items' => [['product_id' => 1, 'quantity' => 2]],
        ]);

        $response = $rpcClient->handle($request);
        $result = $response->getResult();

        // 断言
        $this->assertEquals(456, $result['order_id']);
    }
}
```

## Mock 传输器

### 简单 Mock 传输器

```php
<?php

declare(strict_types=1);

namespace App\Test\Mock;

use kuiper\rpc\transporter\TransporterInterface;
use kuiper\rpc\transporter\SessionInterface;
use Psr\Http\Message\RequestInterface;

class MockTransporter implements TransporterInterface
{
    private array $responses = [];
    private int $callCount = 0;

    public function addResponse(string $response): void
    {
        $this->responses[] = $response;
    }

    public function createSession(RequestInterface $request): SessionInterface
    {
        $response = $this->responses[$this->callCount] ?? '{}';
        $this->callCount++;

        return new MockSession($response);
    }

    public function close(): void
    {
        // 清理
    }

    public function getCallCount(): int
    {
        return $this->callCount;
    }
}

class MockSession implements SessionInterface
{
    public function __construct(
        private readonly string $response
    ) {
    }

    public function recv(): string
    {
        return $this->response;
    }

    public function close(): void
    {
        // 清理
    }
}
```

### 使用 Mock 传输器

```php
<?php

declare(strict_types=1);

namespace App\Test\Client;

use PHPUnit\Framework\TestCase;
use kuiper\rpc\client\RpcClient;
use kuiper\rpc\client\RpcResponseFactory;
use App\Test\Mock\MockTransporter;

class PaymentServiceClientTest extends TestCase
{
    public function testProcessPayment(): void
    {
        // 创建 Mock 传输器
        $transporter = new MockTransporter();
        $transporter->addResponse(json_encode([
            'payment_id' => 789,
            'status' => 'success',
        ]));

        // 创建客户端
        $rpcClient = new RpcClient($transporter, new RpcResponseFactory());

        // 执行测试
        $request = $this->createRequest('processPayment', [
            'order_id' => 456,
            'amount' => 100.00,
        ]);

        $response = $rpcClient->handle($request);
        $result = $response->getResult();

        // 断言
        $this->assertEquals(789, $result['payment_id']);
        $this->assertEquals('success', $result['status']);
        $this->assertEquals(1, $transporter->getCallCount());
    }
}
```

## 测试中间件

### 重试中间件测试

```php
<?php

declare(strict_types=1);

namespace App\Test\Middleware;

use PHPUnit\Framework\TestCase;
use kuiper\rpc\client\middleware\Retry;
use kuiper\rpc\client\RpcClient;
use kuiper\rpc\client\RpcResponseFactory;
use kuiper\rpc\transporter\TransporterInterface;
use kuiper\rpc\exception\ConnectionException;
use Mockery as m;

class RetryMiddlewareTest extends TestCase
{
    protected function tearDown(): void
    {
        m::close();
    }

    public function testRetryOnFailure(): void
    {
        // 创建 Mock 传输器，前两次失败，第三次成功
        $transporter = m::mock(TransporterInterface::class);
        $callCount = 0;

        $transporter->shouldReceive('createSession')
            ->times(3)
            ->andReturnUsing(function () use (&$callCount) {
                $callCount++;
                if ($callCount < 3) {
                    throw new ConnectionException($transporter, 'Connection failed');
                }
                return new MockSession(json_encode(['success' => true]));
            });

        // 创建带重试的客户端
        $responseFactory = new RpcResponseFactory();
        $rpcClient = new RpcClient($transporter, $responseFactory);
        $retryMiddleware = new Retry($retryFactory);

        // 执行测试
        $request = $this->createRequest('test', []);
        $response = $retryMiddleware->process($request, $rpcClient);

        // 断言
        $this->assertEquals(['success' => true], $response->getResult());
        $this->assertEquals(3, $callCount);
    }
}
```

### 熔断器中间件测试

```php
<?php

declare(strict_types=1);

namespace App\Test\Middleware;

use PHPUnit\Framework\TestCase;
use kuiper\rpc\client\middleware\CircuitBreaker;
use kuiper\rpc\exception\ServerException;
use Mockery as m;

class CircuitBreakerMiddlewareTest extends TestCase
{
    public function testCircuitBreakerOpens(): void
    {
        // 创建熔断器
        $circuitBreakerFactory = m::mock(CircuitBreakerFactory::class);
        $circuitBreaker = m::mock(CircuitBreaker::class);

        $circuitBreaker->shouldReceive('call')
            ->times(5)
            ->andThrow(new ServerException('Service error'));

        $circuitBreaker->shouldReceive('getState')
            ->andReturn(CircuitBreakerState::OPEN);

        $circuitBreakerFactory->shouldReceive('create')
            ->andReturn($circuitBreaker);

        // 创建中间件
        $middleware = new CircuitBreaker($circuitBreakerFactory);

        // 执行测试
        for ($i = 0; $i < 10; $i++) {
            try {
                $middleware->process($request, $handler);
            } catch (ServerException $e) {
                // 预期异常
            }
        }

        // 断言熔断器打开
        $this->assertEquals(
            CircuitBreakerState::OPEN,
            $circuitBreaker->getState()
        );
    }
}
```

## 集成测试

### 完整流程测试

```php
<?php

declare(strict_types=1);

namespace App\Test\Integration;

use PHPUnit\Framework\TestCase;
use kuiper\rpc\client\RpcClient;
use kuiper\rpc\client\RpcResponseFactory;
use kuiper\rpc\client\ProxyGenerator;
use kuiper\rpc\client\RpcExecutorFactory;
use kuiper\rpc\client\RpcRequestFactory;
use kuiper\rpc\transporter\SocketTcpTransporter;
use kuiper\rpc\transporter\Endpoint;

class UserServiceIntegrationTest extends TestCase
{
    private static ?string $serverProcess = null;

    public static function setUpBeforeClass(): void
    {
        // 启动测试服务器
        $serverPort = 18281;
        self::$serverProcess = popen(
            'php tests/server.php '.$serverPort,
            'r'
        );
        sleep(1); // 等待服务器启动
    }

    public static function tearDownAfterClass(): void
    {
        // 关闭测试服务器
        if (self::$serverProcess) {
            pclose(self::$serverProcess);
        }
    }

    public function testGetUser(): void
    {
        // 创建真实的 RPC 客户端
        $endpoint = new Endpoint('tcp', 'localhost', 18281);
        $transporter = new SocketTcpTransporter($endpoint);

        $rpcClient = new RpcClient(
            $transporter,
            new RpcResponseFactory()
        );

        // 创建代理
        $generator = new ProxyGenerator();
        $class = $generator->generate(UserServiceInterface::class);
        $class->eval();

        $requestFactory = new RpcRequestFactory();
        $executorFactory = new RpcExecutorFactory($requestFactory, $rpcClient);

        $className = $class->getClassName();
        $userService = new $className($executorFactory);

        // 执行测试
        $user = $userService->getUser(123);

        // 断言
        $this->assertIsArray($user);
        $this->assertEquals(123, $user['id']);
        $this->assertArrayHasKey('name', $user);
    }
}
```

## 测试最佳实践

### 1. 使用测试基类

```php
<?php

declare(strict_types=1);

namespace App\Test;

use PHPUnit\Framework\TestCase;
use kuiper\rpc\client\RpcClient;
use kuiper\rpc\client\RpcResponseFactory;

abstract class RpcTestCase extends TestCase
{
    protected function createRpcClient(
        ?TransporterInterface $transporter = null
    ): RpcClient {
        if (null === $transporter) {
            $transporter = $this->createMockTransporter();
        }

        return new RpcClient(
            $transporter,
            new RpcResponseFactory()
        );
    }

    protected function createMockTransporter(): TransporterInterface
    {
        return new class implements TransporterInterface {
            private array $responses = [];
            private int $index = 0;

            public function addResponse(string $response): void
            {
                $this->responses[] = $response;
            }

            public function createSession(RequestInterface $request): SessionInterface
            {
                $response = $this->responses[$this->index] ?? '{}';
                $this->index++;

                return new class($response) implements SessionInterface {
                    public function __construct(private readonly string $response) {}
                    public function recv(): string { return $this->response; }
                    public function close(): void {}
                };
            }

            public function close(): void {}
        };
    }
}
```

### 2. 使用数据提供器

```php
<?php

declare(strict_types=1);

namespace App\Test\Client;

use App\Test\RpcTestCase;

class UserServiceClientTest extends RpcTestCase
{
    public static function userProvider(): array
    {
        return [
            [1, ['id' => 1, 'name' => 'User 1']],
            [2, ['id' => 2, 'name' => 'User 2']],
            [3, ['id' => 3, 'name' => 'User 3']],
        ];
    }

    /**
     * @dataProvider userProvider
     */
    public function testGetUser(int $userId, array $expectedUser): void
    {
        // 创建 Mock 传输器并设置响应
        $transporter = $this->createMockTransporter();
        $transporter->addResponse(json_encode($expectedUser));

        // 创建客户端
        $rpcClient = $this->createRpcClient($transporter);

        // 执行测试
        $request = $this->createRequest('getUser', ['id' => $userId]);
        $response = $rpcClient->handle($request);
        $user = $response->getResult();

        // 断言
        $this->assertEquals($expectedUser, $user);
    }
}
```

### 3. 测试异常处理

```php
<?php

declare(strict_types=1);

namespace App\Test\Client;

use App\Test\RpcTestCase;
use kuiper\rpc\exception\{
    ServerException,
    TimedOutException,
    ConnectionException
};

class ExceptionHandlingTest extends RpcTestCase
{
    public function testServerException(): void
    {
        $this->expectException(ServerException::class);

        $transporter = $this->createMockTransporter();
        $transporter->addResponse(json_encode([
            'error' => ['code' => 500, 'message' => 'Internal Server Error']
        ]));

        $rpcClient = $this->createRpcClient($transporter);
        $request = $this->createRequest('failingMethod', []);

        $rpcClient->handle($request);
    }

    public function testTimeoutException(): void
    {
        $this->expectException(TimedOutException::class);

        $transporter = $this->createThrowingTransporter(
            new TimedOutException('Request timeout')
        );

        $rpcClient = $this->createRpcClient($transporter);
        $request = $this->createRequest('slowMethod', []);

        $rpcClient->handle($request);
    }
}
```

### 4. 使用测试替身

```php
<?php

declare(strict_types=1);

namespace App\Test\Stub;

use App\Service\UserServiceInterface;

class UserServiceStub implements UserServiceInterface
{
    private array $users = [];

    public function __construct()
    {
        $this->users = [
            1 => ['id' => 1, 'name' => 'Test User 1'],
            2 => ['id' => 2, 'name' => 'Test User 2'],
            3 => ['id' => 3, 'name' => 'Test User 3'],
        ];
    }

    public function getUser(int $id): ?array
    {
        return $this->users[$id] ?? null;
    }

    public function createUser(array $data): int
    {
        $id = count($this->users) + 1;
        $this->users[$id] = ['id' => $id, ...$data];
        return $id;
    }
}

// 使用 Stub
$stub = new UserServiceStub();
$user = $stub->getUser(1);
$this->assertEquals(1, $user['id']);
```

### 5. 性能测试

```php
<?php

declare(strict_types=1);

namespace App\Test\Performance;

use PHPUnit\Framework\TestCase;

class RpcPerformanceTest extends TestCase
{
    public function testConcurrentCalls(): void
    {
        $rpcClient = $this->createRpcClient();
        $iterations = 1000;

        $startTime = microtime(true);

        for ($i = 0; $i < $iterations; $i++) {
            $request = $this->createRequest('getUser', ['id' => $i]);
            $rpcClient->handle($request);
        }

        $duration = microtime(true) - $startTime;
        $qps = $iterations / $duration;

        echo "\nQPS: ".round($qps, 2)."\n";
        echo "Average: ".round($duration * 1000 / $iterations, 2)."ms\n";

        // 性能断言
        $this->assertGreaterThan(100, $qps); // 至少 100 QPS
    }
}
```

## 测试工具

### 测试辅助类

```php
<?php

declare(strict_types=1);

namespace App\Test\Helper;

use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\ServiceLocator;
use kuiper\rpc\message\RpcMethod;

class RpcTestHelper
{
    public static function createRequest(
        string $service,
        string $method,
        array $params = []
    ): RpcRequestInterface {
        $serviceLocator = new ServiceLocator($service, '1.0');
        $rpcMethod = new RpcMethod($serviceLocator, $method, $params);

        $request = new RpcRequest();
        $request->withRpcMethod($rpcMethod);

        return $request;
    }

    public static function createResponse(
        array $data,
        bool $success = true
    ): string {
        return json_encode([
            'success' => $success,
            'data' => $data,
        ]);
    }

    public static function createErrorResponse(
        int $code,
        string $message
    ): string {
        return json_encode([
            'success' => false,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ]);
    }
}
```

### 断言辅助类

```php
<?php

declare(strict_types=1);

namespace App\Test\Assert;

use PHPUnit\Framework\Assert;
use kuiper\rpc\message\RpcResponseInterface;

class RpcAssert extends Assert
{
    public static function assertRpcSuccess(
        RpcResponseInterface $response,
        string $message = ''
    ): void {
        self::assertTrue($response->isSuccessful(), $message);
    }

    public static function assertRpcError(
        RpcResponseInterface $response,
        int $expectedCode,
        string $message = ''
    ): void {
        self::assertFalse($response->isSuccessful(), $message);
        self::assertEquals($expectedCode, $response->getErrorCode(), $message);
    }

    public static function assertRpcDataEquals(
        array $expected,
        RpcResponseInterface $response,
        string $message = ''
    ): void {
        self::assertEquals($expected, $response->getResult(), $message);
    }
}
```

## 相关文档

- [客户端使用](./client.md) - RPC 客户端详细说明
- [中间件](./middleware.md) - 中间件测试方法
- [Swoole 集成](./swoole-integration.md) - Swoole 环境测试
