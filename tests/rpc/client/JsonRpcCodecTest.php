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

namespace kuiper\rpc\client;

use kuiper\rpc\codec\JsonRpcDecoder;
use kuiper\rpc\codec\JsonRpcEncoder;
use kuiper\rpc\message\RpcMethodInterface;
use kuiper\rpc\message\RpcRequest;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponse;
use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\message\ServiceLocator;
use kuiper\rpc\transporter\message\TcpTransportRequest;
use kuiper\rpc\transporter\message\TcpTransportResponse;
use PHPUnit\Framework\TestCase;

class JsonRpcCodecTest extends TestCase
{
    private JsonRpcEncoder $encoder;
    private JsonRpcDecoder $decoder;

    protected function setUp(): void
    {
        $this->encoder = new JsonRpcEncoder();
        $this->decoder = new JsonRpcDecoder();
    }

    public function testEncode(): void
    {
        $method = $this->createMock(RpcMethodInterface::class);
        $serviceLocator = new ServiceLocator('testService', '', '1.0');
        $method->method('getServiceLocator')->willReturn($serviceLocator);
        $method->method('getMethodName')->willReturn('testMethod');
        $method->method('getArguments')->willReturn(['arg1', 'arg2']);

        $request = new RpcRequest($method, [], ['arg1', 'arg2']);

        $encoded = $this->encoder->encode($request);
        $decoded = json_decode($encoded->getContent(), true);

        $this->assertEquals('2.0', $decoded['jsonrpc']);
        $this->assertEquals('testService.testMethod', $decoded['method']);
        $this->assertEquals(['arg1', 'arg2'], $decoded['params']);
        $this->assertArrayHasKey('id', $decoded);
    }

    public function testDecodeResult(): void
    {
        $method = $this->createMock(RpcMethodInterface::class);
        $request = new RpcRequest($method, [], []);
        $response = new RpcResponse($request);

        $data = '{"jsonrpc":"2.0","id":1,"result":{"status":"ok"}}';
        $transportResponse = new TcpTransportResponse($data);
        $result = $this->decoder->decode($transportResponse, $response);

        $this->assertEquals(['status' => 'ok'], $result->getResult());
        $this->assertNull($result->getError());
    }

    public function testDecodeError(): void
    {
        $method = $this->createMock(RpcMethodInterface::class);
        $request = new RpcRequest($method, [], []);
        $response = new RpcResponse($request);

        $data = '{"jsonrpc":"2.0","id":1,"error":{"code":-32600,"message":"Invalid Request"}}';
        $transportResponse = new TcpTransportResponse($data);
        $result = $this->decoder->decode($transportResponse, $response);

        $this->assertNotNull($result->getError());
    }
}
