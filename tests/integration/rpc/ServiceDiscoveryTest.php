<?php

declare(strict_types=1);

namespace kuiper\integration\rpc;

use Composer\Autoload\ClassLoader;
use kuiper\di\ContainerBuilder;
use kuiper\helper\Config;
use kuiper\logger\LoggerConfiguration;
use kuiper\rpc\message\ServiceLocator;
use kuiper\rpc\servicediscovery\ChainedServiceResolver;
use kuiper\rpc\servicediscovery\InMemoryServiceResolver;
use kuiper\rpc\servicediscovery\ServiceEndpoint;
use kuiper\rpc\servicediscovery\ServiceResolverInterface;
use kuiper\rpc\servicediscovery\loadbalance\LoadBalanceAlgorithm;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * 验证 RPC 服务发现模块文档中代码示例的集成测试
 */
class ServiceDiscoveryTest extends TestCase
{
    /**
     * 测试 ServiceResolverInterface 接口存在
     */
    public function testServiceResolverInterfaceExists(): void
    {
        $this->assertTrue(interface_exists(ServiceResolverInterface::class));
    }

    /**
     * 测试 InMemoryServiceResolver 类存在
     */
    public function testInMemoryServiceResolverClassExists(): void
    {
        $this->assertTrue(class_exists(InMemoryServiceResolver::class));
    }

    /**
     * 测试 ChainedServiceResolver 类存在
     */
    public function testChainedServiceResolverClassExists(): void
    {
        $this->assertTrue(class_exists(ChainedServiceResolver::class));
    }

    /**
     * 测试 ServiceEndpoint 类存在
     */
    public function testServiceEndpointClassExists(): void
    {
        $this->assertTrue(class_exists(ServiceEndpoint::class));
    }

    /**
     * 测试 LoadBalanceAlgorithm 类存在
     */
    public function testLoadBalanceAlgorithmClassExists(): void
    {
        $this->assertTrue(class_exists(LoadBalanceAlgorithm::class));
    }

    /**
     * 测试 InMemoryServiceResolver 创建
     */
    public function testInMemoryServiceResolverCreation(): void
    {
        $serviceResolver = InMemoryServiceResolver::create([
            'user-service@tcp://192.168.1.10:8080;tcp://192.168.1.11:8080',
            'order-service@tcp://192.168.1.20:8080',
        ]);

        $this->assertInstanceOf(InMemoryServiceResolver::class, $serviceResolver);
        $this->assertInstanceOf(ServiceResolverInterface::class, $serviceResolver);
    }

    /**
     * 测试 InMemoryServiceResolver 解析服务
     */
    public function testInMemoryServiceResolverResolve(): void
    {
        $serviceResolver = InMemoryServiceResolver::create([
            'user-service@tcp://192.168.1.10:8080',
        ]);

        $serviceLocator = new ServiceLocator('user-service', 'default', '1.0');
        $serviceEndpoint = $serviceResolver->resolve($serviceLocator);

        $this->assertInstanceOf(ServiceEndpoint::class, $serviceEndpoint);
    }

    /**
     * 测试 ServiceEndpoint 创建
     */
    public function testServiceEndpointCreation(): void
    {
        $serviceLocator = new ServiceLocator('user-service', 'default', '1.0');
        $serviceEndpoint = ServiceEndpoint::fromString('user-service@tcp://192.168.1.10:8080');

        $this->assertInstanceOf(ServiceEndpoint::class, $serviceEndpoint);
    }

    /**
     * 测试负载均衡算法常量
     */
    public function testLoadBalanceAlgorithmConstants(): void
    {
        $this->assertTrue(defined(LoadBalanceAlgorithm::class . '::ROUND_ROBIN'));
        $this->assertTrue(defined(LoadBalanceAlgorithm::class . '::RANDOM'));
        $this->assertTrue(defined(LoadBalanceAlgorithm::class . '::EQUALITY'));
    }

    /**
     * 测试 ChainedServiceResolver 创建
     */
    public function testChainedServiceResolverCreation(): void
    {
        $chainedResolver = new ChainedServiceResolver([
            new InMemoryServiceResolver(),
        ]);

        $this->assertInstanceOf(ChainedServiceResolver::class, $chainedResolver);
        $this->assertInstanceOf(ServiceResolverInterface::class, $chainedResolver);
    }

    /**
     * 测试 DnsServiceResolver 类存在
     */
    public function testDnsServiceResolverClassExists(): void
    {
        $this->assertTrue(class_exists(\kuiper\rpc\servicediscovery\DnsServiceResolver::class));
    }

    /**
     * 测试 CachedServiceResolver 类存在
     */
    public function testCachedServiceResolverClassExists(): void
    {
        $this->assertTrue(class_exists(\kuiper\rpc\servicediscovery\CachedServiceResolver::class));
    }

    /**
     * 测试 ServiceDiscovery 中间件类存在
     */
    public function testServiceDiscoveryMiddlewareClassExists(): void
    {
        $this->assertTrue(class_exists(\kuiper\rpc\client\middleware\ServiceDiscovery::class));
    }

    /**
     * 测试通过 DI 容器配置
     */
    public function testContainerConfiguration(): void
    {
        $config = Config::create([
            'application' => [
                'name' => 'rpc-service-discovery-test',
                'logging' => [
                    'path' => sys_get_temp_dir() . '/kuiper-sd-test-logs',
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
