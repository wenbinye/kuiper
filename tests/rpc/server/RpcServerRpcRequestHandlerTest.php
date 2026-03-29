<?php

declare(strict_types=1);

namespace kuiper\rpc\tests\server;

use kuiper\rpc\message\RpcMethod;
use kuiper\rpc\message\RpcRequest;
use kuiper\rpc\message\RpcResponse;
use kuiper\rpc\message\ServiceLocatorImpl;
use kuiper\rpc\server\RpcServerRpcRequestHandler;
use kuiper\rpc\server\ServiceRegistry;
use PHPUnit\Framework\TestCase;

class RpcServerRpcRequestHandlerTest extends TestCase
{
    private RpcServerRpcRequestHandler $handler;
    private ServiceRegistry $registry;
    private TestResponseFactory $responseFactory;

    protected function setUp(): void
    {
        $this->registry = new ServiceRegistry();
        $this->responseFactory = new TestResponseFactory();
        $this->handler = new RpcServerRpcRequestHandler(
            $this->registry,
            $this->responseFactory
        );
    }

    public function testServeReturnsCorrectResult(): void
    {
        $service = new TestGreetingService();
        $this->registry->register('TestService', $service);

        $locator = new ServiceLocatorImpl('TestService', 'default', '1.0');
        $rpcMethod = new RpcMethod('TestService', $locator, 'greet', ['name' => 'World']);
        $request = new RpcRequest($rpcMethod);

        $response = $this->handler->serve($request);

        $this->assertNull($response->getError());
        $this->assertEquals(['Hello, World'], $response->getResult());
    }

    public function testHandleReturnsErrorWhenServiceNotFound(): void
    {
        $locator = new ServiceLocatorImpl('NonExistent', 'default', '1.0');
        $rpcMethod = new RpcMethod('NonExistent', $locator, 'greet', []);
        $request = new RpcRequest($rpcMethod);

        $response = $this->handler->handle($request);

        $this->assertNotNull($this->responseFactory->lastError);
    }
}

class TestGreetingService
{
    public function greet(string $name): string
    {
        return 'Hello, ' . $name;
    }
}

class TestResponseFactory implements \kuiper\rpc\server\RpcServerResponseFactoryInterface
{
    public ?\kuiper\rpc\message\RpcRequestInterface $lastRequest = null;
    public mixed $lastResult = null;
    public ?\Throwable $lastError = null;

    public function createResponse(\kuiper\rpc\message\RpcRequestInterface $request, mixed $result): \kuiper\rpc\message\RpcResponseInterface
    {
        $this->lastRequest = $request;
        $this->lastResult = $result;

        return new RpcResponse($request, is_array($result) ? $result : [$result]);
    }

    public function createErrorResponse(\kuiper\rpc\message\RpcRequestInterface $request, \Throwable $error): \kuiper\rpc\message\RpcResponseInterface
    {
        $this->lastRequest = $request;
        $this->lastError = $error;

        return new RpcResponse($request, [], $error);
    }
}
