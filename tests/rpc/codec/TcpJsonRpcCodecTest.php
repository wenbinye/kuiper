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

use kuiper\jsonrpc\core\JsonRpcProtocol;
use kuiper\rpc\message\RpcMethodInterface;
use kuiper\rpc\message\RpcRequest;
use kuiper\rpc\message\RpcResponse;
use kuiper\rpc\message\ServiceLocator;
use kuiper\rpc\transporter\Endpoint;
use kuiper\rpc\transporter\message\TcpTransportRequest;
use kuiper\rpc\transporter\message\TcpTransportResponse;
use PHPUnit\Framework\TestCase;

/**
 * 测试 TcpJsonRpcCodec.
 */
class TcpJsonRpcCodecTest extends TestCase
{
    private TcpJsonRpcCodec $codec;

    protected function setUp(): void
    {
        $this->codec = new TcpJsonRpcCodec();
    }

    public function testEncodeReturnsTcpTransportRequest(): void
    {
        $method = $this->createMock(RpcMethodInterface::class);
        $serviceLocator = new ServiceLocator('testService', 'default', '1.0');
        $method->method('getServiceLocator')->willReturn($serviceLocator);
        $method->method('getMethodName')->willReturn('testMethod');
        $method->method('getArguments')->willReturn(['arg1', 'arg2']);

        $request = new RpcRequest($method);

        $result = $this->codec->encode($request);

        $this->assertInstanceOf(TcpTransportRequest::class, $result);
    }

    public function testEncodeContentEndsWithEof(): void
    {
        $method = $this->createMock(RpcMethodInterface::class);
        $serviceLocator = new ServiceLocator('svc', '', '1.0');
        $method->method('getServiceLocator')->willReturn($serviceLocator);
        $method->method('getMethodName')->willReturn('method');
        $method->method('getArguments')->willReturn([]);

        $request = new RpcRequest($method);

        $result = $this->codec->encode($request);
        $content = $result->getContent();

        $this->assertStringEndsWith(JsonRpcProtocol::EOF, $content);
    }

    public function testEncodeContentContainsValidJsonRpcData(): void
    {
        $method = $this->createMock(RpcMethodInterface::class);
        $serviceLocator = new ServiceLocator('calc', 'math', '2.0');
        $method->method('getServiceLocator')->willReturn($serviceLocator);
        $method->method('getMethodName')->willReturn('add');
        $method->method('getArguments')->willReturn([1, 2]);

        $request = new RpcRequest($method);

        $result = $this->codec->encode($request);
        // Remove the EOF terminator to get the JSON part
        $jsonPart = rtrim($result->getContent(), JsonRpcProtocol::EOF);
        $data = json_decode($jsonPart, true);

        $this->assertEquals('2.0', $data['jsonrpc']);
        $this->assertEquals('calc.add', $data['method']);
        $this->assertEquals([1, 2], $data['params']);
        $this->assertArrayHasKey('id', $data);
    }

    public function testEncodeStoresEndpointInMetadata(): void
    {
        $method = $this->createMock(RpcMethodInterface::class);
        $serviceLocator = new ServiceLocator('svc', '', '1.0');
        $method->method('getServiceLocator')->willReturn($serviceLocator);
        $method->method('getMethodName')->willReturn('method');
        $method->method('getArguments')->willReturn([]);

        $endpoint = Endpoint::fromString('tcp://example.com:8080');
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

        $transportResponse = new TcpTransportResponse('{"jsonrpc":"2.0","id":1,"result":{"data":"value"}}');

        $result = $this->codec->decode($transportResponse, $rpcResponse);

        $this->assertEquals(['data' => 'value'], $result->getResult());
        $this->assertNull($result->getError());
    }

    public function testDecodeParsesErrorResponse(): void
    {
        $method = $this->createMock(RpcMethodInterface::class);
        $request = new RpcRequest($method);
        $rpcResponse = new RpcResponse($request);

        $transportResponse = new TcpTransportResponse('{"jsonrpc":"2.0","id":1,"error":{"code":-32600,"message":"Invalid Request"}}');

        $result = $this->codec->decode($transportResponse, $rpcResponse);

        $this->assertNotNull($result->getError());
        $this->assertEquals(-32600, $result->getError()->getCode());
        $this->assertEquals('Invalid Request', $result->getError()->getMessage());
    }
}
