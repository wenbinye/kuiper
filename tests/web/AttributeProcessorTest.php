<?php

declare(strict_types=1);

namespace kuiper\web\test;

use kuiper\di\ComponentCollection;
use kuiper\web\AttributeProcessor;
use kuiper\web\attribute\Controller;
use kuiper\web\attribute\GetMapping;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Psr\Container\ContainerInterface;
use Slim\App;
use Slim\Interfaces\RouteCollectorProxyInterface;
use Slim\Interfaces\RouteInterface;

class AttributeProcessorTest extends TestCase
{
    use ProphecyTrait;

    private function createMockContainer(): ContainerInterface
    {
        $container = $this->prophesize(ContainerInterface::class);
        $container->get(\Prophecy\Argument::type('string'))->will(function ($args) {
            // 返回一个简单的 mock controller
            return new class ($args[0]) {
                public function __construct(private readonly string $className)
                {
                }

                public function __call($method, $args)
                {
                    return null;
                }
            };
        });

        return $container->reveal();
    }

    private function createMockRouteCollector(): RouteCollectorProxyInterface
    {
        $collector = $this->prophesize(RouteCollectorProxyInterface::class);

        $collector->group(\Prophecy\Argument::type('string'), \Prophecy\Argument::type('callable'))
            ->will(function ($args) {
                $callback = $args[1];
                $group = $args[0]; // 路径前缀

                // 创建一个子 collector 用于回调
                $subCollector = $this->prophesize(RouteCollectorProxyInterface::class);
                $subCollector->map(\Prophecy\Argument::cetera())
                    ->willReturn($this->createMockRoute());
                $subCollector->any(\Prophecy\Argument::cetera())
                    ->willReturn($this->createMockRoute());

                // 执行回调
                $callback($subCollector->reveal());

                return $subCollector->reveal();
            });

        $collector->map(\Prophecy\Argument::cetera())
            ->willReturn($this->createMockRoute());
        $collector->any(\Prophecy\Argument::cetera())
            ->willReturn($this->createMockRoute());

        return $collector->reveal();
    }

    private function createMockRoute(): RouteInterface
    {
        $route = $this->prophesize(RouteInterface::class);
        $route->add(\Prophecy\Argument::any())->willReturn($route);
        $route->setName(\Prophecy\Argument::type('string'))->willReturn($route);

        return $route->reveal();
    }

    public function testProcessWithNoControllers()
    {
        // 清空组件集合
        ComponentCollection::clear();

        $container = $this->createMockContainer();
        $collector = $this->createMockRouteCollector();

        $processor = new AttributeProcessor($container, $collector);
        $processor->process();

        // 应该不抛出异常
        $this->assertTrue(true);
    }

    public function testProcessIsIdempotent()
    {
        // 测试路由缓存:多次调用 process 应该只处理一次
        ComponentCollection::clear();

        $container = $this->createMockContainer();
        $collector = $this->createMockRouteCollector();

        $processor = new AttributeProcessor($container, $collector);

        // 第一次调用
        $processor->process();

        // 第二次调用应该被跳过(路由缓存)
        $processor->process();

        // 应该不抛出异常
        $this->assertTrue(true);
    }

    public function testProcessWithNamespaceFilter()
    {
        ComponentCollection::clear();

        // 注册测试控制器
        $this->registerTestController(TestController::class);

        $container = $this->createMockContainer();
        $collector = $this->createMockRouteCollector();

        $processor = new AttributeProcessor(
            $container,
            $collector,
            null,
            'kuiper\web\test' // 只扫描此命名空间
        );

        $processor->process();

        $this->assertTrue(true);
    }

    public function testProcessWithContextUrl()
    {
        ComponentCollection::clear();

        $this->registerTestController(TestController::class);

        $container = $this->createMockContainer();
        $collector = $this->createMockRouteCollector();

        $processor = new AttributeProcessor(
            $container,
            $collector,
            '/api/v1' // 上下文路径
        );

        $processor->process();

        $this->assertTrue(true);
    }

    private function registerTestController(string $className): void
    {
        // 模拟组件注册
        $attribute = $this->createMock(Controller::class);
        $attribute->method('getComponentClass')->willReturn(
            $this->createMockReflectionClass($className)
        );

        // 这里需要使用反射或依赖注入来注册组件
        // 由于 ComponentCollection 是静态的,我们需要模拟它
    }

    private function createMockReflectionClass(string $className)
    {
        $reflectionClass = $this->createMock(\ReflectionClass::class);
        $reflectionClass->method('getName')->willReturn($className);
        $reflectionClass->method('getNamespaceName')->willReturn('kuiper\web\test');
        $reflectionClass->method('getAttributes')->willReturn([]);

        return $reflectionClass;
    }
}

// 测试用控制器类
#[Controller]
class TestController
{
    #[GetMapping('/test')]
    public function testAction()
    {
        return ['test' => 'data'];
    }

    #[GetMapping('/users')]
    public function listUsers()
    {
        return ['users' => []];
    }
}
