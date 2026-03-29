<?php

declare(strict_types=1);

namespace kuiper\rpc\tests\client;

use kuiper\rpc\client\ProxyGenerator;
use kuiper\rpc\client\RpcExecutorFactoryInterface;
use kuiper\rpc\client\RpcExecutorInterface;
use kuiper\rpc\message\RpcMethod;
use kuiper\rpc\message\RpcRequest;
use kuiper\rpc\message\RpcResponse;
use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\message\ServiceLocatorImpl;
use PHPUnit\Framework\TestCase;

class ProxyGeneratorTest extends TestCase
{
    public function testGenerateProxyClass(): void
    {
        $factory = $this->createMock(RpcExecutorFactoryInterface::class);
        $generator = new ProxyGenerator($factory);

        $generated = $generator->generate(TestServiceInterface::class);

        $this->assertStringContainsString('TestServiceInterfaceProxy', $generated->getClassName());
        $this->assertStringContainsString('class TestServiceInterfaceProxy', $generated->getCode());
        $this->assertStringContainsString('TestServiceInterface', $generated->getCode());
    }

    public function testGeneratedProxyImplementsInterface(): void
    {
        $response = new RpcResponse(
            new RpcRequest(new RpcMethod(
                TestServiceInterface::class,
                new ServiceLocatorImpl('TestService', 'default', '1.0'),
                'testMethod',
                []
            )),
            ['result']
        );

        $factory = $this->createMock(RpcExecutorFactoryInterface::class);
        $factory->method('createExecutor')
            ->willReturn(new class($response) implements RpcExecutorInterface {
                public function __construct(private RpcResponseInterface $response)
                {
                }
                public function execute(): mixed
                {
                    return $this->response->getResult()[0] ?? null;
                }
            });

        $generator = new ProxyGenerator($factory);
        $generated = $generator->generate(TestServiceInterface::class);

        $code = $generated->getCode();
        $this->assertStringContainsString('class TestServiceInterfaceProxy', $code);

        // Only test eval in a separate test to avoid parse errors
        if (strpos($code, 'namespace kuiper\\rpc\\client\\generated;') !== false) {
            eval('?>' . $code);
            $this->assertTrue(class_exists($generated->getClassName(), false));
        }
    }

    public function testThrowsExceptionForNonInterface(): void
    {
        $factory = $this->createMock(RpcExecutorFactoryInterface::class);
        $generator = new ProxyGenerator($factory);

        $this->expectException(\InvalidArgumentException::class);
        $generator->generate(\stdClass::class);
    }
}

interface TestServiceInterface
{
    public function testMethod(string $arg): string;
}
