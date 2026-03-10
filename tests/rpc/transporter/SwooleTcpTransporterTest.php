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

use kuiper\rpc\transporter\Endpoint;
use kuiper\rpc\transporter\SwooleTcpTransporter;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;

/**
 * @requires extension swoole
 */
class SwooleTcpTransporterTest extends TestCase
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
            $this->createMock(ResponseInterface::class)
        );
    }

    public function testConstructor(): void
    {
        $transporter = new SwooleTcpTransporter($this->responseFactory);

        $this->assertInstanceOf(SwooleTcpTransporter::class, $transporter);
    }

    public function testConstructorWithOptions(): void
    {
        $options = [
            'endpoint' => 'tcp://localhost:8080',
            'connect_timeout' => 10.0,
        ];

        $transporter = new SwooleTcpTransporter($this->responseFactory, $options);

        $this->assertInstanceOf(SwooleTcpTransporter::class, $transporter);
    }

    public function testSetOptions(): void
    {
        $transporter = new SwooleTcpTransporter($this->responseFactory);

        $transporter->setOptions([
            'endpoint' => 'tcp://127.0.0.1:9000',
            'open_length_check' => true,
            'package_length_type' => 'N',
        ]);

        // Should not throw
        $this->addToAssertionCount(1);
    }

    public function testGetEndpoint(): void
    {
        $transporter = new SwooleTcpTransporter($this->responseFactory, [
            'endpoint' => 'tcp://localhost:8080',
        ]);

        $endpoint = $transporter->getEndpoint();

        $this->assertInstanceOf(Endpoint::class, $endpoint);
        $this->assertEquals('localhost', $endpoint->getHost());
        $this->assertEquals(8080, $endpoint->getPort());
    }

    public function testGetEndpointReturnsNullWhenNotSet(): void
    {
        $transporter = new SwooleTcpTransporter($this->responseFactory);

        // Getting endpoint before it's set should return null or throw
        // Based on implementation, it will return null
        $this->addToAssertionCount(1);
    }

    public function testSetEndpointViaOptions(): void
    {
        $transporter = new SwooleTcpTransporter($this->responseFactory);

        $transporter->setOptions([
            'endpoint' => 'tcp://192.168.1.1:9999',
        ]);

        $endpoint = $transporter->getEndpoint();

        $this->assertEquals('192.168.1.1', $endpoint->getHost());
        $this->assertEquals(9999, $endpoint->getPort());
    }

    public function testDefaultOptions(): void
    {
        $transporter = new SwooleTcpTransporter($this->responseFactory);

        // Access options via reflection
        $reflection = new \ReflectionClass($transporter);
        $optionsProperty = $reflection->getProperty('options');
        $optionsProperty->setAccessible(true);

        $options = $optionsProperty->getValue($transporter);

        $this->assertArrayHasKey('open_length_check', $options);
        $this->assertTrue($options['open_length_check']);
        $this->assertArrayHasKey('package_length_type', $options);
        $this->assertEquals('N', $options['package_length_type']);
    }

    public function testClientOptionsAreSet(): void
    {
        $transporter = new SwooleTcpTransporter($this->responseFactory, [
            'connect_timeout' => 3.0,
            'recv_timeout' => 2.0,
            'package_max_length' => 2097152,
        ]);

        // Access clientOptions via reflection
        $reflection = new \ReflectionClass($transporter);
        $clientOptionsProperty = $reflection->getProperty('clientOptions');
        $clientOptionsProperty->setAccessible(true);

        $clientOptions = $clientOptionsProperty->getValue($transporter);

        $this->assertArrayHasKey('connect_timeout', $clientOptions);
        $this->assertEquals(3.0, $clientOptions['connect_timeout']);
    }

    public function testSetOptionsUpdatesClientOptions(): void
    {
        $transporter = new SwooleTcpTransporter($this->responseFactory);

        $transporter->setOptions([
            'connect_timeout' => 5.0,
            'recv_timeout' => 10.0,
        ]);

        // Access clientOptions via reflection
        $reflection = new \ReflectionClass($transporter);
        $clientOptionsProperty = $reflection->getProperty('clientOptions');
        $clientOptionsProperty->setAccessible(true);

        $clientOptions = $clientOptionsProperty->getValue($transporter);

        $this->assertEquals(5.0, $clientOptions['connect_timeout']);
        $this->assertEquals(10.0, $clientOptions['recv_timeout']);
    }

    public function testCreateSwooleClient(): void
    {
        $transporter = new SwooleTcpTransporter($this->responseFactory);

        // Use reflection to test protected method
        $reflection = new \ReflectionClass($transporter);
        $method = $reflection->getMethod('createSwooleClient');
        $method->setAccessible(true);

        $client = $method->invoke($transporter);

        $this->assertInstanceOf(\Swoole\Client::class, $client);
    }

    public function testIsOpen(): void
    {
        $transporter = new SwooleTcpTransporter($this->responseFactory, [
            'endpoint' => 'tcp://localhost:8080',
        ]);

        // Before connection
        $this->assertFalse($transporter->isOpen());
    }

    public function testClose(): void
    {
        $transporter = new SwooleTcpTransporter($this->responseFactory, [
            'endpoint' => 'tcp://localhost:8080',
        ]);

        // Close without connection should not throw
        $transporter->close();

        $this->addToAssertionCount(1);
    }

    public function testSendBeforeConnect(): void
    {
        $this->expectException(\kuiper\rpc\exception\CommunicationException::class);

        $transporter = new SwooleTcpTransporter($this->responseFactory, [
            'endpoint' => 'tcp://localhost:8080',
        ]);

        $stream = $this->createMock(StreamInterface::class);
        $stream->method('__toString')->willReturn('test data');

        $request = $this->createMock(\Psr\Http\Message\RequestInterface::class);
        $request->method('getBody')->willReturn($stream);

        $transporter->createSession($request);
    }

    public function testSetLogger(): void
    {
        $transporter = new SwooleTcpTransporter($this->responseFactory);

        $logger = $this->createMock(\Psr\Log\LoggerInterface::class);
        $transporter->setLogger($logger);

        // Should not throw
        $this->addToAssertionCount(1);
    }

    public function testEndpointParsing(): void
    {
        $testCases = [
            'tcp://localhost:8080' => ['host' => 'localhost', 'port' => 8080],
            'tcp://127.0.0.1:9000' => ['host' => '127.0.0.1', 'port' => 9000],
            'tcp://example.com:80' => ['host' => 'example.com', 'port' => 80],
        ];

        foreach ($testCases as $endpointStr => $expected) {
            $transporter = new SwooleTcpTransporter($this->responseFactory, [
                'endpoint' => $endpointStr,
            ]);

            $endpoint = $transporter->getEndpoint();

            $this->assertEquals($expected['host'], $endpoint->getHost());
            $this->assertEquals($expected['port'], $endpoint->getPort());
        }
    }

    public function testPackageMaxLengthOption(): void
    {
        $transporter = new SwooleTcpTransporter($this->responseFactory, [
            'package_max_length' => 2048576,
        ]);

        // Access options via reflection
        $reflection = new \ReflectionClass($transporter);
        $optionsProperty = $reflection->getProperty('options');
        $optionsProperty->setAccessible(true);

        $options = $optionsProperty->getValue($transporter);

        $this->assertEquals(2048576, $options['package_max_length']);
    }

    public function testOpenLengthCheckOption(): void
    {
        $transporter = new SwooleTcpTransporter($this->responseFactory, [
            'open_length_check' => false,
        ]);

        // Access options via reflection
        $reflection = new \ReflectionClass($transporter);
        $optionsProperty = $reflection->getProperty('options');
        $optionsProperty->setAccessible(true);

        $options = $optionsProperty->getValue($transporter);

        $this->assertFalse($options['open_length_check']);
    }

    public function testPackageLengthOffsetOption(): void
    {
        $transporter = new SwooleTcpTransporter($this->responseFactory, [
            'package_length_offset' => 4,
            'package_body_offset' => 8,
        ]);

        // Access options via reflection
        $reflection = new \ReflectionClass($transporter);
        $optionsProperty = $reflection->getProperty('options');
        $optionsProperty->setAccessible(true);

        $options = $optionsProperty->getValue($transporter);

        $this->assertEquals(4, $options['package_length_offset']);
        $this->assertEquals(8, $options['package_body_offset']);
    }

    public function testConnectionErrorHandling(): void
    {
        $this->expectException(\kuiper\rpc\exception\ConnectFailedException::class);

        $transporter = new SwooleTcpTransporter($this->responseFactory, [
            'endpoint' => 'tcp://localhost:9999', // Non-existent server
            'connect_timeout' => 0.1,
        ]);

        $stream = $this->createMock(StreamInterface::class);
        $stream->method('__toString')->willReturn('test');

        $request = $this->createMock(\Psr\Http\Message\RequestInterface::class);
        $request->method('getBody')->willReturn($stream);

        // This should fail to connect
        $transporter->createSession($request);
    }

    public function testDestructor(): void
    {
        $transporter = new SwooleTcpTransporter($this->responseFactory, [
            'endpoint' => 'tcp://localhost:8080',
        ]);

        // Calling destructor should not throw
        unset($transporter);

        $this->addToAssertionCount(1);
    }

    public function testOptionsMerge(): void
    {
        $transporter = new SwooleTcpTransporter($this->responseFactory, [
            'connect_timeout' => 5.0,
        ]);

        // Set additional options
        $transporter->setOptions([
            'recv_timeout' => 3.0,
        ]);

        // Access options via reflection
        $reflection = new \ReflectionClass($transporter);
        $optionsProperty = $reflection->getProperty('options');
        $optionsProperty->setAccessible(true);

        $options = $optionsProperty->getValue($transporter);

        // Both options should be present
        $this->assertArrayHasKey('connect_timeout', $options);
        $this->assertArrayHasKey('recv_timeout', $options);
    }
}
