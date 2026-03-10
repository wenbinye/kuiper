<?php

declare(strict_types=1);

namespace kuiper\integration\rpc;

use Composer\Autoload\ClassLoader;
use GuzzleHttp\Client;
use kuiper\di\ContainerBuilder;
use kuiper\helper\Config;
use kuiper\logger\LoggerConfiguration;
use kuiper\rpc\transporter\Endpoint;
use kuiper\rpc\transporter\GuzzleHttpTransporter;
use kuiper\rpc\transporter\SocketTcpTransporter;
use kuiper\rpc\transporter\TransporterInterface;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * 验证 RPC 传输器模块文档中代码示例的集成测试
 */
class TransportersTest extends TestCase
{
    /**
     * 测试 TransporterInterface 接口存在
     */
    public function testTransporterInterfaceExists(): void
    {
        $this->assertTrue(interface_exists(TransporterInterface::class));
    }

    /**
     * 测试 GuzzleHttpTransporter 类存在
     */
    public function testGuzzleHttpTransporterClassExists(): void
    {
        $this->assertTrue(class_exists(GuzzleHttpTransporter::class));
    }

    /**
     * 测试 SocketTcpTransporter 类存在
     */
    public function testSocketTcpTransporterClassExists(): void
    {
        $this->assertTrue(class_exists(SocketTcpTransporter::class));
    }

    /**
     * 测试 Endpoint 类存在
     */
    public function testEndpointClassExists(): void
    {
        $this->assertTrue(class_exists(Endpoint::class));
    }

    /**
     * 测试 GuzzleHttpTransporter 创建
     */
    public function testGuzzleHttpTransporterCreation(): void
    {
        $httpClient = new Client([
            'base_uri' => 'http://user-service:8080',
            'timeout' => 30,
            'connect_timeout' => 5,
        ]);

        $transporter = new GuzzleHttpTransporter($httpClient);

        $this->assertInstanceOf(GuzzleHttpTransporter::class, $transporter);
        $this->assertInstanceOf(TransporterInterface::class, $transporter);
    }

    /**
     * 测试 Endpoint 创建
     */
    public function testEndpointCreation(): void
    {
        $endpoint = new Endpoint(
            'tcp',
            '192.168.1.100',
            8080,
            5.0,
            30.0
        );

        $this->assertInstanceOf(Endpoint::class, $endpoint);
        $this->assertEquals('tcp', $endpoint->getProtocol());
        $this->assertEquals('192.168.1.100', $endpoint->getHost());
        $this->assertEquals(8080, $endpoint->getPort());
    }

    /**
     * 测试带权重的 Endpoint 创建
     */
    public function testEndpointWithWeight(): void
    {
        $endpoint = new Endpoint(
            'tcp',
            '192.168.1.100',
            8080,
            5.0,
            30.0,
            ['weight' => 100]
        );

        $this->assertInstanceOf(Endpoint::class, $endpoint);
    }

    /**
     * 测试 SocketTcpTransporter 创建
     */
    public function testSocketTcpTransporterCreation(): void
    {
        $psr17Factory = new Psr17Factory();
        $endpoint = new Endpoint('tcp', '192.168.1.100', 8080, 5.0, 30.0);

        $transporter = new SocketTcpTransporter(
            $psr17Factory,
            ['endpoint' => $endpoint]
        );

        $this->assertInstanceOf(SocketTcpTransporter::class, $transporter);
        $this->assertInstanceOf(TransporterInterface::class, $transporter);
    }

    /**
     * 测试 SwooleTcpTransporter 类存在
     */
    public function testSwooleTcpTransporterClassExists(): void
    {
        $this->assertTrue(class_exists(\kuiper\rpc\transporter\SwooleTcpTransporter::class));
    }

    /**
     * 测试 SwooleCoroutineTcpTransporter 类存在
     */
    public function testSwooleCoroutineTcpTransporterClassExists(): void
    {
        $this->assertTrue(class_exists(\kuiper\rpc\transporter\SwooleCoroutineTcpTransporter::class));
    }

    /**
     * 测试 PooledTransporter 类存在
     */
    public function testPooledTransporterClassExists(): void
    {
        $this->assertTrue(class_exists(\kuiper\rpc\transporter\PooledTransporter::class));
    }

    /**
     * 测试传输器异常类存在
     */
    public function testTransporterExceptionClassesExist(): void
    {
        $this->assertTrue(class_exists(\kuiper\rpc\exception\ConnectFailedException::class));
        $this->assertTrue(class_exists(\kuiper\rpc\exception\ConnectionException::class));
        $this->assertTrue(class_exists(\kuiper\rpc\exception\TimedOutException::class));
    }

    /**
     * 测试 Endpoint 从字符串创建
     */
    public function testEndpointFromString(): void
    {
        $endpoint = Endpoint::fromString('tcp://192.168.1.100:8080');

        $this->assertInstanceOf(Endpoint::class, $endpoint);
        $this->assertEquals('tcp', $endpoint->getProtocol());
        $this->assertEquals('192.168.1.100', $endpoint->getHost());
        $this->assertEquals(8080, $endpoint->getPort());
    }

    /**
     * 测试通过 DI 容器配置
     */
    public function testContainerConfiguration(): void
    {
        $config = Config::create([
            'application' => [
                'name' => 'rpc-transporter-test',
                'logging' => [
                    'path' => sys_get_temp_dir() . '/kuiper-transporter-test-logs',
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
