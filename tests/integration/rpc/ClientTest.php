<?php

declare(strict_types=1);

namespace kuiper\integration\rpc;

use Composer\Autoload\ClassLoader;
use GuzzleHttp\Client;
use kuiper\di\ContainerBuilder;
use kuiper\helper\Config;
use kuiper\integration\rpc\fixtures\OrderServiceClient;
use kuiper\integration\rpc\fixtures\TestUserServiceClient;
use kuiper\integration\rpc\fixtures\UserServiceInterface;
use kuiper\logger\LoggerConfiguration;
use kuiper\rpc\attribute\RpcClient;
use kuiper\rpc\client\RpcClient as RpcClientClass;
use kuiper\rpc\message\ServiceLocator;
use kuiper\rpc\transporter\Endpoint;
use kuiper\rpc\transporter\GuzzleHttpTransporter;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * 验证 RPC 客户端模块文档中代码示例的集成测试
 */
class ClientTest extends TestCase
{
    /**
     * 测试 Guzzle HTTP 传输器创建
     */
    public function testGuzzleHttpTransporterCreation(): void
    {
        // 创建 HTTP 客户端
        $httpClient = new Client([
            'base_uri' => 'http://user-service:8080',
            'timeout' => 30,
        ]);

        // 创建传输器
        $transporter = new GuzzleHttpTransporter($httpClient);

        $this->assertInstanceOf(GuzzleHttpTransporter::class, $transporter);
    }

    /**
     * 测试 TCP 传输器创建
     */
    public function testTcpTransporterCreation(): void
    {
        // 创建 TCP 端点
        $endpoint = new Endpoint(
            'tcp',           // 协议
            '192.168.1.100', // 主机
            8080,            // 端口
            5.0,             // 连接超时
            30.0             // 接收超时
        );

        // 创建响应工厂
        $psr17Factory = new Psr17Factory();

        // 创建 TCP 传输器 - 注意构造函数签名
        $transporter = new \kuiper\rpc\transporter\SocketTcpTransporter(
            $psr17Factory,
            ['endpoint' => $endpoint]
        );

        $this->assertInstanceOf(\kuiper\rpc\transporter\SocketTcpTransporter::class, $transporter);
        $this->assertSame($endpoint, $transporter->getEndpoint());
    }

    /**
     * 测试 ServiceLocator 创建
     */
    public function testServiceLocator(): void
    {
        $serviceLocator = new ServiceLocator('user-service', 'default', '1.0');

        $this->assertInstanceOf(\kuiper\rpc\message\ServiceLocatorInterface::class, $serviceLocator);
        $this->assertEquals('user-service', $serviceLocator->getName());
        $this->assertEquals('1.0', $serviceLocator->getVersion());
    }

    /**
     * 测试 RpcClient 属性类存在和参数
     */
    public function testRpcClientAttribute(): void
    {
        $this->assertTrue(class_exists(RpcClient::class));

        // 使用反射检查 RpcClient 属性
        $reflection = new \ReflectionClass(RpcClient::class);
        $constructor = $reflection->getConstructor();

        $this->assertNotNull($constructor);
        $params = $constructor->getParameters();

        // 检查属性参数存在
        $paramNames = array_map(fn ($p) => $p->getName(), $params);
        $this->assertContains('service', $paramNames);
        $this->assertContains('version', $paramNames);
        $this->assertContains('endpoint', $paramNames);
        $this->assertContains('protocol', $paramNames);
    }

    /**
     * 测试服务接口定义
     */
    public function testServiceInterfaceDefinition(): void
    {
        // 验证接口存在
        $this->assertTrue(interface_exists(UserServiceInterface::class));

        $reflection = new \ReflectionClass(UserServiceInterface::class);

        $this->assertTrue($reflection->hasMethod('getUser'));
        $this->assertTrue($reflection->hasMethod('listUsers'));
        $this->assertTrue($reflection->hasMethod('createUser'));
        $this->assertTrue($reflection->hasMethod('updateUser'));
        $this->assertTrue($reflection->hasMethod('deleteUser'));
    }

    /**
     * 测试带有 RpcClient 属性的客户端类
     */
    public function testRpcClientAnnotatedClass(): void
    {
        // 验证客户端类存在
        $this->assertTrue(class_exists(TestUserServiceClient::class));

        $reflection = new \ReflectionClass(TestUserServiceClient::class);

        // 检查是否有 RpcClient 属性
        $attributes = $reflection->getAttributes(RpcClient::class);
        $this->assertCount(1, $attributes);

        // 获取属性参数
        $rpcClientAttr = $attributes[0]->newInstance();
        $this->assertNotNull($rpcClientAttr);
    }

    /**
     * 测试 OrderServiceClient 带有重试和熔断属性
     */
    public function testOrderServiceClientWithMiddlewareAttributes(): void
    {
        $this->assertTrue(class_exists(OrderServiceClient::class));

        $reflection = new \ReflectionClass(OrderServiceClient::class);

        // 检查 RpcClient 属性
        $rpcClientAttrs = $reflection->getAttributes(RpcClient::class);
        $this->assertCount(1, $rpcClientAttrs);

        // 检查 Retry 属性
        $retryAttrs = $reflection->getAttributes(\kuiper\rpc\attribute\Retry::class);
        $this->assertCount(1, $retryAttrs);

        // 检查 CircuitBreaker 属性
        $circuitBreakerAttrs = $reflection->getAttributes(\kuiper\rpc\attribute\CircuitBreaker::class);
        $this->assertCount(1, $circuitBreakerAttrs);
    }

    /**
     * 测试 RPC 异常类存在
     */
    public function testRpcExceptionClassesExist(): void
    {
        $this->assertTrue(class_exists(\kuiper\rpc\exception\ServerException::class));
        $this->assertTrue(class_exists(\kuiper\rpc\exception\ClientException::class));
        $this->assertTrue(class_exists(\kuiper\rpc\exception\TimedOutException::class));
        $this->assertTrue(class_exists(\kuiper\rpc\exception\ConnectionException::class));
    }

    /**
     * 测试 RpcClient 实现正确的接口
     */
    public function testRpcClientImplementsInterfaces(): void
    {
        $reflection = new \ReflectionClass(RpcClientClass::class);

        $interfaces = $reflection->getInterfaceNames();
        $this->assertContains(\kuiper\rpc\RpcRequestHandlerInterface::class, $interfaces);
        $this->assertContains(\kuiper\rpc\transporter\Closable::class, $interfaces);
    }

    /**
     * 测试通过 DI 容器获取 RpcClient 配置
     */
    public function testContainerConfiguration(): void
    {
        $config = Config::create([
            'application' => [
                'name' => 'rpc-client-test',
                'logging' => [
                    'path' => sys_get_temp_dir() . '/kuiper-rpc-test-logs',
                    'loggers' => [
                        'root' => [
                            'console' => false,
                            'level' => 'debug',
                            'log_file' => 'test.log',
                        ],
                    ],
                ],
            ],
        ]);

        $classLoader = new ClassLoader();
        $classLoader->setPsr4("kuiper\\integration\\rpc\\fixtures\\", __DIR__ . '/fixtures/');

        $builder = new ContainerBuilder($classLoader, $config);
        $builder->addConfiguration(new LoggerConfiguration());
        $builder->componentScan(["kuiper\\integration\\rpc\\fixtures"]);

        $container = $builder->build();

        // 验证容器可以构建
        $this->assertNotNull($container);

        // 验证可以获取 Logger
        $logger = $container->get(LoggerInterface::class);
        $this->assertInstanceOf(LoggerInterface::class, $logger);
    }
}
