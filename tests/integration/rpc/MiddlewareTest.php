<?php

declare(strict_types=1);

namespace kuiper\integration\rpc;

use Composer\Autoload\ClassLoader;
use kuiper\di\ContainerBuilder;
use kuiper\helper\Config;
use kuiper\logger\LoggerConfiguration;
use kuiper\rpc\attribute\CircuitBreaker;
use kuiper\rpc\attribute\Retry;
use kuiper\rpc\middleware\MiddlewareInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * 验证 RPC 中间件模块文档中代码示例的集成测试
 */
class MiddlewareTest extends TestCase
{
    /**
     * 测试 MiddlewareInterface 接口存在
     */
    public function testMiddlewareInterfaceExists(): void
    {
        $this->assertTrue(interface_exists(MiddlewareInterface::class));
    }

    /**
     * 测试 Retry 属性类存在
     */
    public function testRetryAttributeExists(): void
    {
        $this->assertTrue(class_exists(Retry::class));
    }

    /**
     * 测试 CircuitBreaker 属性类存在
     */
    public function testCircuitBreakerAttributeExists(): void
    {
        $this->assertTrue(class_exists(CircuitBreaker::class));
    }

    /**
     * 测试 Retry 属性可以实例化
     */
    public function testRetryAttributeInstantiation(): void
    {
        $retry = new Retry();

        $this->assertInstanceOf(Retry::class, $retry);
    }

    /**
     * 测试 CircuitBreaker 属性可以实例化
     */
    public function testCircuitBreakerAttributeInstantiation(): void
    {
        $circuitBreaker = new CircuitBreaker();

        $this->assertInstanceOf(CircuitBreaker::class, $circuitBreaker);
    }

    /**
     * 测试 Retry 属性继承 AbstractMiddlewareFactory
     */
    public function testRetryExtendsAbstractMiddlewareFactory(): void
    {
        $reflection = new \ReflectionClass(Retry::class);

        $this->assertTrue($reflection->isSubclassOf(\kuiper\rpc\middleware\AbstractMiddlewareFactory::class));
    }

    /**
     * 测试 CircuitBreaker 属性继承 AbstractMiddlewareFactory
     */
    public function testCircuitBreakerExtendsAbstractMiddlewareFactory(): void
    {
        $reflection = new \ReflectionClass(CircuitBreaker::class);

        $this->assertTrue($reflection->isSubclassOf(\kuiper\rpc\middleware\AbstractMiddlewareFactory::class));
    }

    /**
     * 测试负载均衡算法类存在
     */
    public function testLoadBalanceAlgorithmExists(): void
    {
        $this->assertTrue(class_exists(\kuiper\rpc\servicediscovery\loadbalance\LoadBalanceAlgorithm::class));
    }

    /**
     * 测试负载均衡算法常量
     */
    public function testLoadBalanceAlgorithmConstants(): void
    {
        $class = \kuiper\rpc\servicediscovery\loadbalance\LoadBalanceAlgorithm::class;

        $this->assertTrue(defined("$class::ROUND_ROBIN"));
        $this->assertTrue(defined("$class::RANDOM"));
        $this->assertTrue(defined("$class::EQUALITY"));
    }

    /**
     * 测试 InMemoryServiceResolver 类存在
     */
    public function testInMemoryServiceResolverExists(): void
    {
        $this->assertTrue(class_exists(\kuiper\rpc\servicediscovery\InMemoryServiceResolver::class));
    }

    /**
     * 测试中间件接口方法签名
     */
    public function testMiddlewareInterfaceMethod(): void
    {
        $reflection = new \ReflectionClass(MiddlewareInterface::class);

        $this->assertTrue($reflection->hasMethod('process'));

        $method = $reflection->getMethod('process');
        $this->assertEquals(2, $method->getNumberOfParameters());
    }

    /**
     * 测试通过 DI 容器配置
     */
    public function testContainerConfiguration(): void
    {
        $config = Config::create([
            'application' => [
                'name' => 'rpc-middleware-test',
                'logging' => [
                    'path' => sys_get_temp_dir() . '/kuiper-middleware-test-logs',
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
