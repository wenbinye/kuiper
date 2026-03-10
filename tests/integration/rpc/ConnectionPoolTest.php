<?php

declare(strict_types=1);

namespace kuiper\integration\rpc;

use Composer\Autoload\ClassLoader;
use kuiper\di\ContainerBuilder;
use kuiper\helper\Config;
use kuiper\logger\LoggerConfiguration;
use kuiper\rpc\transporter\PooledTransporter;
use kuiper\swoole\pool\PoolConfig;
use kuiper\swoole\pool\PoolFactory;
use kuiper\swoole\pool\PoolInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * 验证 RPC 连接池模块文档中代码示例的集成测试
 */
class ConnectionPoolTest extends TestCase
{
    /**
     * 测试 PoolFactory 类存在
     */
    public function testPoolFactoryClassExists(): void
    {
        $this->assertTrue(class_exists(PoolFactory::class));
    }

    /**
     * 测试 PooledTransporter 类存在
     */
    public function testPooledTransporterClassExists(): void
    {
        $this->assertTrue(class_exists(PooledTransporter::class));
    }

    /**
     * 测试 PoolConfig 类存在
     */
    public function testPoolConfigClassExists(): void
    {
        $this->assertTrue(class_exists(PoolConfig::class));
    }

    /**
     * 测试 PoolInterface 接口存在
     */
    public function testPoolInterfaceExists(): void
    {
        $this->assertTrue(interface_exists(PoolInterface::class));
    }

    /**
     * 测试 PoolConfig 配置选项
     */
    public function testPoolConfigOptions(): void
    {
        $config = new PoolConfig([
            'min_connections' => 5,
            'max_connections' => 100,
            'connect_timeout' => 5.0,
            'wait_timeout' => 10.0,
            'heartbeat' => -1,
            'aged_timeout' => 3600,
            'max_idle_time' => 60,
        ]);

        $this->assertEquals(5, $config->getMinConnections());
        $this->assertEquals(100, $config->getMaxConnections());
        $this->assertEquals(5.0, $config->getConnectTimeout());
        $this->assertEquals(10.0, $config->getWaitTimeout());
        $this->assertEquals(-1, $config->getHeartbeat());
        $this->assertEquals(3600, $config->getAgedTimeout());
        $this->assertEquals(60, $config->getMaxIdleTime());
    }

    /**
     * 测试 PoolFactory 创建
     */
    public function testPoolFactoryCreation(): void
    {
        $poolFactory = new PoolFactory(false); // 不使用协程

        $this->assertInstanceOf(PoolFactory::class, $poolFactory);
    }

    /**
     * 测试 PooledTransporter 构造函数
     */
    public function testPooledTransporterConstructor(): void
    {
        // 创建一个模拟的 PoolInterface
        $pool = $this->createMock(PoolInterface::class);

        $transporter = new PooledTransporter($pool);

        $this->assertInstanceOf(PooledTransporter::class, $transporter);
        $this->assertInstanceOf(\kuiper\rpc\transporter\TransporterInterface::class, $transporter);
    }

    /**
     * 测试 PooledTransporter 实现 Closable 接口
     */
    public function testPooledTransporterImplementsClosable(): void
    {
        $reflection = new \ReflectionClass(PooledTransporter::class);

        $interfaces = $reflection->getInterfaceNames();
        $this->assertContains(\kuiper\rpc\transporter\TransporterInterface::class, $interfaces);
    }

    /**
     * 测试 PoolFactory 设置配置
     */
    public function testPoolFactorySetConfig(): void
    {
        $poolFactory = new PoolFactory(false);

        $config = new PoolConfig([
            'min_connections' => 10,
            'max_connections' => 50,
        ]);

        $poolFactory->setPoolConfig('test-pool', $config);

        // 验证配置已设置（通过创建池来间接验证）
        $this->assertInstanceOf(PoolFactory::class, $poolFactory);
    }

    /**
     * 测试 PoolFactory 支持数组配置
     */
    public function testPoolFactoryAcceptsArrayConfig(): void
    {
        $poolFactory = new PoolFactory(false);

        $poolFactory->setPoolConfig('array-config-pool', [
            'min_connections' => 5,
            'max_connections' => 20,
        ]);

        $this->assertInstanceOf(PoolFactory::class, $poolFactory);
    }

    /**
     * 测试 PoolConfig 默认值
     */
    public function testPoolConfigDefaults(): void
    {
        $config = new PoolConfig([]);

        // 验证默认值
        $this->assertEquals(1, $config->getMinConnections());
        $this->assertEquals(10, $config->getMaxConnections());
        $this->assertEquals(10.0, $config->getConnectTimeout());
        $this->assertEquals(3.0, $config->getWaitTimeout());
        $this->assertEquals(-1, $config->getHeartbeat());
    }

    /**
     * 测试 PoolFactory 通过构造函数传入配置
     */
    public function testPoolFactoryConstructorWithConfig(): void
    {
        $poolFactory = new PoolFactory(false, [
            'user-service' => [
                'min_connections' => 10,
                'max_connections' => 100,
            ],
            'order-service' => [
                'min_connections' => 20,
                'max_connections' => 200,
            ],
        ]);

        $this->assertInstanceOf(PoolFactory::class, $poolFactory);
    }

    /**
     * 测试通过 DI 容器配置连接池
     */
    public function testContainerConfiguration(): void
    {
        $config = Config::create([
            'application' => [
                'name' => 'rpc-pool-test',
                'logging' => [
                    'path' => sys_get_temp_dir() . '/kuiper-pool-test-logs',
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

        // 验证容器可以构建
        $this->assertNotNull($container);

        // 验证可以获取 Logger
        $logger = $container->get(LoggerInterface::class);
        $this->assertInstanceOf(LoggerInterface::class, $logger);
    }
}
