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

use kuiper\rpc\message\RpcMethodInterface;
use kuiper\rpc\message\RpcRequest;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponse;
use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\message\ServiceLocator;
use kuiper\rpc\transporter\message\TcpTransportRequest;
use kuiper\rpc\transporter\message\TcpTransportResponse;
use PHPUnit\Framework\TestCase;

/**
 * 测试 AbstractJsonRpcCodec 抽象基类.
 *
 * 使用 TestableAbstractJsonRpcCodec 子类来测试 protected 方法
 */
class AbstractJsonRpcCodecTest extends TestCase
{
    private TestableAbstractJsonRpcCodec $codec;

    protected function setUp(): void
    {
        $this->codec = new TestableAbstractJsonRpcCodec();
    }

    public function testBuildJsonRpcData(): void
    {
        $method = $this->createMock(RpcMethodInterface::class);
        $serviceLocator = new ServiceLocator('testService', 'default', '1.0');
        $method->method('getServiceLocator')->willReturn($serviceLocator);
        $method->method('getMethodName')->willReturn('testMethod');
        $method->method('getArguments')->willReturn(['arg1', 'arg2']);

        $request = new RpcRequest($method);

        $data = $this->codec->publicBuildJsonRpcData($request);

        $this->assertEquals('2.0', $data['jsonrpc']);
        $this->assertEquals('testService.testMethod', $data['method']);
        $this->assertEquals(['arg1', 'arg2'], $data['params']);
        $this->assertArrayHasKey('id', $data);
    }

    public function testParseJsonRpcResponseWithResult(): void
    {
        $method = $this->createMock(RpcMethodInterface::class);
        $request = new RpcRequest($method);
        $rpcResponse = new RpcResponse($request);

        $transportResponse = new TcpTransportResponse('{"jsonrpc":"2.0","id":1,"result":{"status":"ok"}}');
        $result = $this->codec->publicParseJsonRpcResponse($transportResponse, $rpcResponse);

        $this->assertEquals(['status' => 'ok'], $result->getResult());
        $this->assertNull($result->getError());
    }

    public function testParseJsonRpcResponseWithError(): void
    {
        $method = $this->createMock(RpcMethodInterface::class);
        $request = new RpcRequest($method);
        $rpcResponse = new RpcResponse($request);

        $transportResponse = new TcpTransportResponse('{"jsonrpc":"2.0","id":1,"error":{"code":-32600,"message":"Invalid Request"}}');
        $result = $this->codec->publicParseJsonRpcResponse($transportResponse, $rpcResponse);

        $this->assertNotNull($result->getError());
        $this->assertEquals(-32600, $result->getError()->getCode());
        $this->assertEquals('Invalid Request', $result->getError()->getMessage());
    }

    public function testParseJsonRpcResponseWithEmptyResult(): void
    {
        $method = $this->createMock(RpcMethodInterface::class);
        $request = new RpcRequest($method);
        $rpcResponse = new RpcResponse($request);

        $transportResponse = new TcpTransportResponse('{"jsonrpc":"2.0","id":1,"result":null}');
        $result = $this->codec->publicParseJsonRpcResponse($transportResponse, $rpcResponse);

        $this->assertEquals([], $result->getResult());
    }
}

/**
 * Testable concrete implementation of AbstractJsonRpcCodec.
 *
 * Exposes protected methods for unit testing
 */
class TestableAbstractJsonRpcCodec extends AbstractJsonRpcCodec
{
    public function publicBuildJsonRpcData(RpcRequestInterface $request): array
    {
        return $this->buildJsonRpcData($request);
    }

    public function publicParseJsonRpcResponse(
        \kuiper\rpc\transporter\message\TransportResponseInterface $response,
        RpcResponseInterface $rpcResponse
    ): RpcResponseInterface {
        return $this->parseJsonRpcResponse($response, $rpcResponse);
    }

    public function encode(RpcRequestInterface $request): \kuiper\rpc\transporter\message\TransportRequestInterface
    {
        return new TcpTransportRequest('{}');
    }

    public function decode(
        \kuiper\rpc\transporter\message\TransportResponseInterface $response,
        RpcResponseInterface $rpcResponse
    ): RpcResponseInterface {
        return $rpcResponse;
    }
}
