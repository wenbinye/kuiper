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

namespace kuiper\rpc\codec;

use GuzzleHttp\Psr7\Response;
use kuiper\rpc\message\RpcMethodInterface;
use kuiper\rpc\message\RpcRequest;
use kuiper\rpc\message\RpcResponse;
use kuiper\rpc\message\ServiceLocator;
use kuiper\rpc\transporter\Endpoint;
use kuiper\rpc\transporter\message\HttpTransportRequest;
use kuiper\rpc\transporter\message\HttpTransportResponse;
use PHPUnit\Framework\TestCase;

/**
 * 测试 HttpJsonRpcCodec.
 */
class HttpJsonRpcCodecTest extends TestCase
{
    private HttpJsonRpcCodec $codec;

    protected function setUp(): void
    {
        $this->codec = new HttpJsonRpcCodec('http://localhost:8080');
    }

    public function testEncodeReturnsHttpTransportRequest(): void
    {
        $method = $this->createMock(RpcMethodInterface::class);
        $serviceLocator = new ServiceLocator('testService', 'default', '1.0');
        $method->method('getServiceLocator')->willReturn($serviceLocator);
        $method->method('getMethodName')->willReturn('testMethod');
        $method->method('getArguments')->willReturn(['arg1', 'arg2']);

        $request = new RpcRequest($method);

        $result = $this->codec->encode($request);

        $this->assertInstanceOf(HttpTransportRequest::class, $result);
        $psr7Request = $result->getHttpRequest();
        $this->assertEquals('POST', $psr7Request->getMethod());
        $this->assertEquals('http://localhost:8080', (string) $psr7Request->getUri());
        $this->assertEquals('application/json', $psr7Request->getHeaderLine('Content-Type'));
    }

    public function testEncodeBodyContainsValidJsonRpcData(): void
    {
        $method = $this->createMock(RpcMethodInterface::class);
        $serviceLocator = new ServiceLocator('calc', 'math', '2.0');
        $method->method('getServiceLocator')->willReturn($serviceLocator);
        $method->method('getMethodName')->willReturn('add');
        $method->method('getArguments')->willReturn([1, 2]);

        $request = new RpcRequest($method);

        $result = $this->codec->encode($request);
        $content = $result->getContent();
        $data = json_decode($content, true);

        $this->assertEquals('2.0', $data['jsonrpc']);
        $this->assertEquals('calc.add', $data['method']);
        $this->assertEquals([1, 2], $data['params']);
        $this->assertArrayHasKey('id', $data);
    }

    public function testEncodeUsesEndpointUriWhenNoBaseUri(): void
    {
        $codec = new HttpJsonRpcCodec();
        $method = $this->createMock(RpcMethodInterface::class);
        $serviceLocator = new ServiceLocator('svc', '', '1.0');
        $method->method('getServiceLocator')->willReturn($serviceLocator);
        $method->method('getMethodName')->willReturn('method');
        $method->method('getArguments')->willReturn([]);

        $endpoint = Endpoint::fromString('http://example.com:9000/path?timeout=5');
        $request = (new RpcRequest($method))->withEndpoint($endpoint);

        $result = $codec->encode($request);
        $psr7Request = $result->getHttpRequest();

        $this->assertStringContainsString('example.com:9000', (string) $psr7Request->getUri());
    }

    public function testEncodeStoresEndpointInMetadata(): void
    {
        $method = $this->createMock(RpcMethodInterface::class);
        $serviceLocator = new ServiceLocator('svc', '', '1.0');
        $method->method('getServiceLocator')->willReturn($serviceLocator);
        $method->method('getMethodName')->willReturn('method');
        $method->method('getArguments')->willReturn([]);

        $endpoint = Endpoint::fromString('http://example.com:8080');
        $request = (new RpcRequest($method))->withEndpoint($endpoint);

        $result = $this->codec->encode($request);

        $this->assertArrayHasKey('endpoint', $result->getMetadata());
        $this->assertSame($endpoint, $result->getMetadata()['endpoint']);
    }

    public function testDecodeParsesSuccessResponse(): void
    {
        $method = $this->createMock(RpcMethodInterface::class);
        $request = new RpcRequest($method);
        $rpcResponse = new RpcResponse($request);

        $psr7Response = new Response(200, [], '{"jsonrpc":"2.0","id":1,"result":{"data":"value"}}');
        $transportResponse = new HttpTransportResponse($psr7Response);

        $result = $this->codec->decode($transportResponse, $rpcResponse);

        $this->assertEquals(['data' => 'value'], $result->getResult());
        $this->assertNull($result->getError());
    }

    public function testDecodeParsesErrorResponse(): void
    {
        $method = $this->createMock(RpcMethodInterface::class);
        $request = new RpcRequest($method);
        $rpcResponse = new RpcResponse($request);

        $psr7Response = new Response(200, [], '{"jsonrpc":"2.0","id":1,"error":{"code":-32600,"message":"Invalid Request"}}');
        $transportResponse = new HttpTransportResponse($psr7Response);

        $result = $this->codec->decode($transportResponse, $rpcResponse);

        $this->assertNotNull($result->getError());
        $this->assertEquals(-32600, $result->getError()->getCode());
        $this->assertEquals('Invalid Request', $result->getError()->getMessage());
    }
}
