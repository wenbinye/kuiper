<?php

declare(strict_types=1);

namespace kuiper\integration\rpc;

use Composer\Autoload\ClassLoader;
use kuiper\di\ContainerBuilder;
use kuiper\helper\Config;
use kuiper\logger\LoggerConfiguration;
use kuiper\rpc\transporter\SwooleCoroutineTcpTransporter;
use kuiper\rpc\transporter\Endpoint;
use kuiper\swoole\pool\PoolFactory;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * 验证 RPC Swoole 集成模块文档中代码示例的集成测试
 */
class SwooleIntegrationTest extends TestCase
{
    /**
     * 测试 SwooleCoroutineTcpTransporter 类存在
     */
    public function testSwooleCoroutineTcpTransporterClassExists(): void
    {
        $this->assertTrue(class_exists(SwooleCoroutineTcpTransporter::class));
    }

    /**
     * 测试 PoolFactory 类存在
     */
    public function testPoolFactoryClassExists(): void
    {
        $this->assertTrue(class_exists(PoolFactory::class));
    }

    /**
     * 测试 SwooleTcpTransporter 类存在
     */
    public function testSwooleTcpTransporterClassExists(): void
    {
        $this->assertTrue(class_exists(\kuiper\rpc\transporter\SwooleTcpTransporter::class));
    }

    /**
     * 测试 Swoole 相关类存在
     */
    public function testSwooleClassesExist(): void
    {
        $this->assertTrue(interface_exists(\kuiper\swoole\pool\PoolInterface::class));
        $this->assertTrue(class_exists(\kuiper\swoole\pool\PoolConfig::class));
    }

    /**
     * 测试 RpcServerRpcRequestHandler 类存在
     */
    public function testRpcServerRpcRequestHandlerClassExists(): void
    {
        $this->assertTrue(class_exists(\kuiper\rpc\server\RpcServerRpcRequestHandler::class));
    }

    /**
     * 测试 Service 属性类存在
     */
    public function testServiceAttributeClassExists(): void
    {
        $this->assertTrue(class_exists(\kuiper\rpc\server\Service::class));
    }

    /**
     * 测试 Endpoint 创建
     */
    public function testEndpointCreation(): void
    {
        $endpoint = new Endpoint('tcp', '192.168.1.100', 8080, 5.0, 30.0);

        $this->assertInstanceOf(Endpoint::class, $endpoint);
        $this->assertEquals('tcp', $endpoint->getProtocol());
        $this->assertEquals('192.168.1.100', $endpoint->getHost());
        $this->assertEquals(8080, $endpoint->getPort());
    }

    /**
     * 测试 PoolFactory 创建
     */
    public function testPoolFactoryCreation(): void
    {
        $poolFactory = new PoolFactory(false);

        $this->assertInstanceOf(PoolFactory::class, $poolFactory);
    }

    /**
     * 测试通过 DI 容器配置
     */
    public function testContainerConfiguration(): void
    {
        $config = Config::create([
            'application' => [
                'name' => 'rpc-swoole-test',
                'logging' => [
                    'path' => sys_get_temp_dir() . '/kuiper-swoole-test-logs',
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
        $builder = new ContainerBuilder($classLoader, $config);
        $builder->addConfiguration(new LoggerConfiguration());

        $container = $builder->build();

        $this->assertNotNull($container);

        $logger = $container->get(LoggerInterface::class);
        $this->assertInstanceOf(LoggerInterface::class, $logger);
    }
}
