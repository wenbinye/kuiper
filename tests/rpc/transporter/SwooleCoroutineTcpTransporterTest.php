<?php

/*
 * This file is part of the Kuiper package.
 *
 * (c) Ye Wenbin <wenbinye@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace kuiper\rpc\transporter;

use kuiper\rpc\transporter\SwooleCoroutineTcpTransporter;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseFactoryInterface;

/**
 * @requires extension swoole
 */
class SwooleCoroutineTcpTransporterTest extends TestCase
{
    private ResponseFactoryInterface $responseFactory;

    protected function setUp(): void
    {
        parent::setUp();

        if (!extension_loaded('swoole')) {
            $this->markTestSkipped('Swoole extension is not loaded');
        }

        $this->responseFactory = $this->createMock(ResponseFactoryInterface::class);
        $this->responseFactory->method('createResponse')->willReturn(
            $this->createMock(\Psr\Http\Message\ResponseInterface::class)
        );
    }

    public function testConstructor(): void
    {
        $transporter = new SwooleCoroutineTcpTransporter($this->responseFactory);

        $this->assertInstanceOf(SwooleCoroutineTcpTransporter::class, $transporter);
    }

    public function testExtendsSwooleTcpTransporter(): void
    {
        $transporter = new SwooleCoroutineTcpTransporter($this->responseFactory);

        $this->assertInstanceOf(SwooleTcpTransporter::class, $transporter);
    }

    public function testCreateSwooleClientReturnsCoroutineClient(): void
    {
        $transporter = new SwooleCoroutineTcpTransporter($this->responseFactory);

        // Use reflection to test protected method
        $reflection = new \ReflectionClass($transporter);
        $method = $reflection->getMethod('createSwooleClient');
        $method->setAccessible(true);

        $client = $method->invoke($transporter);

        $this->assertInstanceOf(\Swoole\Coroutine\Client::class, $client);
    }

    public function testCreateCoroutineClientUsesTcpType(): void
    {
        $transporter = new SwooleCoroutineTcpTransporter($this->responseFactory);

        $reflection = new \ReflectionClass($transporter);
        $method = $reflection->getMethod('createSwooleClient');
        $method->setAccessible(true);

        $client = $method->invoke($transporter);

        $this->assertEquals(SWOOLE_TCP, $client->type);
    }

    public function testDoRecvWithTimeout(): void
    {
        $transporter = new SwooleCoroutineTcpTransporter($this->responseFactory, [
            'endpoint' => 'tcp://127.0.0.1:9999',
        ]);

        // Test that doRecv method exists and accepts timeout parameter
        $reflection = new \ReflectionClass($transporter);
        $method = $reflection->getMethod('doRecv');
        $method->setAccessible(true);

        $parameters = $method->getParameters();

        $this->assertCount(1, $parameters);
        $this->assertEquals('timeout', $parameters[0]->getName());
        $this->assertEquals('float', $parameters[0]->getType());
    }

    public function testInheritsParentOptions(): void
    {
        $transporter = new SwooleCoroutineTcpTransporter($this->responseFactory, [
            'connect_timeout' => 3.0,
            'recv_timeout' => 5.0,
            'open_length_check' => true,
        ]);

        // Access options via reflection
        $reflection = new \ReflectionClass($transporter);
        $optionsProperty = $reflection->getProperty('options');
        $optionsProperty->setAccessible(true);

        $options = $optionsProperty->getValue($transporter);

        $this->assertArrayHasKey('connect_timeout', $options);
        $this->assertArrayHasKey('recv_timeout', $options);
        $this->assertTrue($options['open_length_check']);
    }

    public function testSetOptions(): void
    {
        $transporter = new SwooleCoroutineTcpTransporter($this->responseFactory);

        $transporter->setOptions([
            'endpoint' => 'tcp://localhost:8080',
            'package_max_length' => 2048576,
        ]);

        $endpoint = $transporter->getEndpoint();

        $this->assertEquals('localhost', $endpoint->getHost());
        $this->assertEquals(8080, $endpoint->getPort());
    }

    public function testCoroutineClientInCoroutineContext(): void
    {
        $transporter = new SwooleCoroutineTcpTransporter($this->responseFactory);

        \Swoole\Coroutine\run(function () use ($transporter) {
            // Use reflection to create client in coroutine context
            $reflection = new \ReflectionClass($transporter);
            $method = $reflection->getMethod('createSwooleClient');
            $method->setAccessible(true);

            $client = $method->invoke($transporter);

            $this->assertInstanceOf(\Swoole\Coroutine\Client::class, $client);
        });
    }

    public function testDoRecvOverridesParentMethod(): void
    {
        $transporter = new SwooleCoroutineTcpTransporter($this->responseFactory);

        $reflection = new \ReflectionClass($transporter);

        // Check that doRecv is overridden
        $this->assertTrue($reflection->hasMethod('doRecv'));

        $method = $reflection->getMethod('doRecv');
        $this->assertTrue($method->isProtected());

        // Check it's defined in SwooleCoroutineTcpTransporter, not parent
        $declaringClass = $method->getDeclaringClass();
        $this->assertEquals(SwooleCoroutineTcpTransporter::class, $declaringClass->getName());
    }

    public function testCreateSwooleClientOverridesParentMethod(): void
    {
        $transporter = new SwooleCoroutineTcpTransporter($this->responseFactory);

        $reflection = new \ReflectionClass($transporter);

        // Check that createSwooleClient is overridden
        $this->assertTrue($reflection->hasMethod('createSwooleClient'));

        $method = $reflection->getMethod('createSwooleClient');
        $this->assertTrue($method->isProtected());

        // Check it's defined in SwooleCoroutineTcpTransporter, not parent
        $declaringClass = $method->getDeclaringClass();
        $this->assertEquals(SwooleCoroutineTcpTransporter::class, $declaringClass->getName());
    }

    public function testClientOptionsAreProcessed(): void
    {
        $transporter = new SwooleCoroutineTcpTransporter($this->responseFactory, [
            'connect_timeout' => 2.5,
        ]);

        // Access clientOptions via reflection
        $reflection = new \ReflectionClass($transporter);
        $clientOptionsProperty = $reflection->getProperty('clientOptions');
        $clientOptionsProperty->setAccessible(true);

        $clientOptions = $clientOptionsProperty->getValue($transporter);

        $this->assertArrayHasKey('connect_timeout', $clientOptions);
        $this->assertEquals(2.5, $clientOptions['connect_timeout']);
    }

    public function testTAGConstant(): void
    {
        $reflection = new \ReflectionClass(SwooleCoroutineTcpTransporter::class);

        $this->assertTrue($reflection->hasConstant('TAG'));

        $tag = $reflection->getConstant('TAG');

        $this->assertStringContainsString('SwooleCoroutineTcpTransporter', $tag);
    }

    public function testCloseInCoroutineContext(): void
    {
        $transporter = new SwooleCoroutineTcpTransporter($this->responseFactory, [
            'endpoint' => 'tcp://localhost:8080',
        ]);

        \Swoole\Coroutine\run(function () use ($transporter) {
            // Close should not throw
            $transporter->close();

            $this->addToAssertionCount(1);
        });
    }

    public function testIsOpenInCoroutineContext(): void
    {
        $transporter = new SwooleCoroutineTcpTransporter($this->responseFactory, [
            'endpoint' => 'tcp://localhost:8080',
        ]);

        \Swoole\Coroutine\run(function () use ($transporter) {
            // Should not be open before connection
            $this->assertFalse($transporter->isOpen());
        });
    }
}
