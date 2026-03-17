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

use kuiper\rpc\codec\CodecRegistry;
use kuiper\rpc\codec\RpcDecoderInterface;
use kuiper\rpc\codec\RpcEncoderInterface;
use kuiper\rpc\message\RpcMethodInterface;
use kuiper\rpc\message\RpcRequest;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponse;
use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\message\ServiceLocator;
use kuiper\rpc\transporter\message\TcpTransportRequest;
use kuiper\rpc\transporter\message\TcpTransportResponse;
use PHPUnit\Framework\TestCase;

class CodecRegistryTest extends TestCase
{
    public function testEncoderInterface(): void
    {
        $encoder = $this->createMock(RpcEncoderInterface::class);
        $this->assertInstanceOf(RpcEncoderInterface::class, $encoder);
    }

    public function testDecoderInterface(): void
    {
        $decoder = $this->createMock(RpcDecoderInterface::class);
        $this->assertInstanceOf(RpcDecoderInterface::class, $decoder);
    }

    public function testRegistry(): void
    {
        $registry = new CodecRegistry();
        $encoder = $this->createMock(RpcEncoderInterface::class);
        $decoder = $this->createMock(RpcDecoderInterface::class);

        $registry->register('jsonrpc', $encoder, $decoder);

        $this->assertSame($encoder, $registry->getEncoder('jsonrpc'));
        $this->assertSame($decoder, $registry->getDecoder('jsonrpc'));
    }

    public function testEncoderEncode(): void
    {
        $encoder = new class implements RpcEncoderInterface {
            public function encode(RpcRequestInterface $request): \kuiper\rpc\transporter\message\TransportRequestInterface
            {
                return new TcpTransportRequest(json_encode([
                    'method' => (string) $request->getRpcMethod(),
                    'params' => $request->getParameters(),
                ]));
            }
        };

        $method = $this->createMock(RpcMethodInterface::class);
        $method->method('__toString')->willReturn('test.method');
        $request = new RpcRequest($method, [], ['arg1', 'arg2']);

        $encoded = $encoder->encode($request);
        $decoded = json_decode($encoded->getContent(), true);

        $this->assertEquals('test.method', $decoded['method']);
        $this->assertEquals(['arg1', 'arg2'], $decoded['params']);
    }

    public function testDecoderDecode(): void
    {
        $decoder = new class implements RpcDecoderInterface {
            public function decode(\kuiper\rpc\transporter\message\TransportResponseInterface $response, RpcResponseInterface $rpcResponse): RpcResponseInterface
            {
                $decoded = json_decode($response->getContent(), true);
                if (isset($decoded['error'])) {
                    return $rpcResponse->withError(new \Exception($decoded['error']['message']));
                }

                return $rpcResponse->withResult($decoded['result'] ?? []);
            }
        };

        $method = $this->createMock(RpcMethodInterface::class);
        $request = new RpcRequest($method, [], []);
        $response = new RpcResponse($request);

        $data = '{"result":{"status":"ok"}}';
        $transportResponse = new TcpTransportResponse($data);
        $result = $decoder->decode($transportResponse, $response);

        $this->assertEquals(['status' => 'ok'], $result->getResult());
    }
}
