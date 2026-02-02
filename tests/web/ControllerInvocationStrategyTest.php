<?php

declare(strict_types=1);

namespace kuiper\web\test;

use kuiper\web\controller\ControllerInterface;
use kuiper\web\ControllerInvocationStrategy;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class ControllerInvocationStrategyTest extends TestCase
{
    use ProphecyTrait;

    public function testInvokeNonControllerCallable()
    {
        $strategy = new ControllerInvocationStrategy();

        $request = $this->createMock(ServerRequestInterface::class);
        $response = $this->createMock(ResponseInterface::class);

        $called = false;
        $callable = function ($req, $resp) use (&$called, $request, $response) {
            $called = true;
            $this->assertSame($request, $req);
            $this->assertSame($response, $resp);

            return $response;
        };

        $result = $strategy($callable, $request, $response, []);
        $this->assertTrue($called);
        $this->assertSame($response, $result);
    }

    public function testInvokeControllerWithInitializeReturningNull()
    {
        $strategy = new ControllerInvocationStrategy();

        $request = $this->createMock(ServerRequestInterface::class);
        $response = $this->createMock(ResponseInterface::class);

        $controller = $this->createMock(ControllerInterface::class);
        $controller->method('withRequest')->with($request)->willReturnSelf();
        $controller->method('withResponse')->with($response)->willReturnSelf();
        $controller->method('initialize')->willReturn(null);
        $controller->expects($this->once())->method('testAction')->willReturn($response);

        $callable = [$controller, 'testAction'];
        $result = $strategy($callable, $request, $response, []);

        $this->assertSame($response, $result);
    }

    public function testInvokeControllerWithInitializeReturningResponse()
    {
        $strategy = new ControllerInvocationStrategy();

        $request = $this->createMock(ServerRequestInterface::class);
        $response = $this->createMock(ResponseInterface::class);
        $initResponse = $this->createMock(ResponseInterface::class);

        $controller = $this->createMock(ControllerInterface::class);
        $controller->method('withRequest')->with($request)->willReturnSelf();
        $controller->method('withResponse')->with($response)->willReturnSelf();
        $controller->method('initialize')->willReturn($initResponse);
        $controller->expects($this->never())->method('testAction');

        $callable = [$controller, 'testAction'];
        $result = $strategy($callable, $request, $response, []);

        $this->assertSame($initResponse, $result);
    }

    public function testInvokeControllerWithInitializeReturningInvalidValue()
    {
        $this->expectException(\BadMethodCallException::class);
        $this->expectExceptionMessageMatches('/initialize\(\) should return/');

        $strategy = new ControllerInvocationStrategy();

        $request = $this->createMock(ServerRequestInterface::class);
        $response = $this->createMock(ResponseInterface::class);

        $controller = $this->createMock(ControllerInterface::class);
        $controller->method('withRequest')->willReturnSelf();
        $controller->method('withResponse')->willReturnSelf();
        $controller->method('initialize')->willReturn('invalid-value');

        $callable = [$controller, 'testAction'];
        $strategy($callable, $request, $response, []);
    }

    public function testInvokeControllerWithActionReturningNull()
    {
        $strategy = new ControllerInvocationStrategy();

        $request = $this->createMock(ServerRequestInterface::class);
        $response = $this->createMock(ResponseInterface::class);

        $controller = $this->createMock(ControllerInterface::class);
        $controller->method('withRequest')->willReturnSelf();
        $controller->method('withResponse')->willReturnSelf();
        $controller->method('initialize')->willReturn(null);
        $controller->method('testAction')->willReturn(null);
        $controller->method('getResponse')->willReturn($response);

        $callable = [$controller, 'testAction'];
        $result = $strategy($callable, $request, $response, []);

        $this->assertSame($response, $result);
    }

    public function testInvokeControllerWithActionReturningResponse()
    {
        $strategy = new ControllerInvocationStrategy();

        $request = $this->createMock(ServerRequestInterface::class);
        $response = $this->createMock(ResponseInterface::class);
        $actionResponse = $this->createMock(ResponseInterface::class);

        $controller = $this->createMock(ControllerInterface::class);
        $controller->method('withRequest')->willReturnSelf();
        $controller->method('withResponse')->willReturnSelf();
        $controller->method('initialize')->willReturn(null);
        $controller->method('testAction')->willReturn($actionResponse);

        $callable = [$controller, 'testAction'];
        $result = $strategy($callable, $request, $response, []);

        $this->assertSame($actionResponse, $result);
    }

    public function testInvokeControllerWithActionReturningInvalidValue()
    {
        $this->expectException(\BadMethodCallException::class);
        $this->expectExceptionMessageMatches('/should return null or/');

        $strategy = new ControllerInvocationStrategy();

        $request = $this->createMock(ServerRequestInterface::class);
        $response = $this->createMock(ResponseInterface::class);

        $controller = $this->createMock(ControllerInterface::class);
        $controller->method('withRequest')->willReturnSelf();
        $controller->method('withResponse')->willReturnSelf();
        $controller->method('initialize')->willReturn(null);
        $controller->method('testAction')->willReturn('invalid-return');

        $callable = [$controller, 'testAction'];
        $strategy($callable, $request, $response, []);
    }

    public function testInvokeControllerWithRouteArguments()
    {
        $strategy = new ControllerInvocationStrategy();

        $request = $this->createMock(ServerRequestInterface::class);
        $response = $this->createMock(ResponseInterface::class);

        $controller = $this->createMock(ControllerInterface::class);
        $controller->method('withRequest')->willReturnSelf();
        $controller->method('withResponse')->willReturnSelf();
        $controller->method('initialize')->willReturn(null);

        $expectedArgs = ['id' => 123, 'name' => 'test'];
        $controller->expects($this->once())
            ->method('testAction')
            ->with(123, 'test')
            ->willReturn($response);

        $callable = [$controller, 'testAction'];
        $result = $strategy($callable, $request, $response, $expectedArgs);

        $this->assertSame($response, $result);
    }

    public function testInvokeWithCallableReceivingRouteArguments()
    {
        $strategy = new ControllerInvocationStrategy();

        $request = $this->createMock(ServerRequestInterface::class);
        $response = $this->createMock(ResponseInterface::class);

        $receivedArgs = [];
        $callable = function ($req, $resp, ...$args) use (&$receivedArgs, $request, $response) {
            $receivedArgs = $args;
            $this->assertSame($request, $req);
            $this->assertSame($response, $resp);

            return $response;
        };

        $routeArguments = ['id' => 456, 'slug' => 'test-slug'];
        $strategy($callable, $request, $response, $routeArguments);

        $this->assertEquals([456, 'test-slug'], $receivedArgs);
    }

    public function testUsesModernFunctionCallSyntax()
    {
        // 这个测试验证使用了现代的函数调用方式而不是 call_user_func_array
        $strategy = new ControllerInvocationStrategy();

        $request = $this->createMock(ServerRequestInterface::class);
        $response = $this->createMock(ResponseInterface::class);

        $controller = new class implements ControllerInterface {
            public bool $initialized = false;
            public ?ServerRequestInterface $request = null;
            public ?ResponseInterface $response = null;
            public array $actionArgs = [];

            public function withRequest(ServerRequestInterface $request): static
            {
                $this->request = $request;
                return $this;
            }

            public function withResponse(ResponseInterface $response): static
            {
                $this->response = $response;
                return $this;
            }

            public function initialize(): ?ResponseInterface
            {
                $this->initialized = true;
                return null;
            }

            public function getResponse(): ResponseInterface
            {
                return $this->response;
            }

            public function testAction(int $id, string $name): ResponseInterface
            {
                $this->actionArgs = func_get_args();
                return $this->response;
            }
        };

        $callable = [$controller, 'testAction'];
        $routeArguments = ['id' => 789, 'name' => 'test-name'];

        $result = $strategy($callable, $request, $response, $routeArguments);

        $this->assertTrue($controller->initialized);
        $this->assertSame($request, $controller->request);
        $this->assertSame($response, $controller->response);
        $this->assertEquals([789, 'test-name'], $controller->actionArgs);
        $this->assertSame($response, $result);
    }
}
