<?php

declare(strict_types=1);

namespace kuiper\rpc\client\tests;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Psr7\Response;
use kuiper\rpc\client\DefaultRpcRequestHandler;
use kuiper\rpc\client\ProxyGenerator;
use kuiper\rpc\client\RpcExecutorFactory;
use kuiper\rpc\client\RpcRequestFactory;
use kuiper\rpc\codec\CodecRegistry;
use kuiper\rpc\codec\HttpJsonRpcCodec;
use kuiper\rpc\transporter\GuzzleHttpTransporter;
use PHPUnit\Framework\TestCase;

class RpcClientIntegrationTest extends TestCase
{
    public function testGetOrderEndToEnd(): void
    {
        // 1. Mock Guzzle ClientInterface，返回 JSON-RPC 响应
        $httpClient = $this->createMock(ClientInterface::class);
        $httpClient->method('send')->willReturn(
            new Response(200, [], json_encode([
                'jsonrpc' => '2.0',
                // Result must be wrapped in array for $result[0] unwrapping
                'result' => [[
                    'order_id' => 'ORD-001',
                    'status' => 'completed',
                    'amount' => 99.99,
                    'created_at' => '2024-01-15T10:00:00+00:00',
                ]],
                'id' => 1,
            ]))
        );

        // 2. 构造完整调用链（必须注册 HttpJsonRpcCodec）
        $transporter = new GuzzleHttpTransporter($httpClient);
        $handler = new DefaultRpcRequestHandler($transporter, new CodecRegistry([new HttpJsonRpcCodec()]));
        $executorFactory = new RpcExecutorFactory($handler, [], new RpcRequestFactory());
        $proxyGenerator = new ProxyGenerator($executorFactory);
        $generated = $proxyGenerator->generate(\kuiper\rpc\client\tests\fixtures\OrderServiceInterface::class);

        // 3. eval 代理类代码并实例化
        $generated->eval();
        $proxyClass = $generated->getClassName();
        $proxy = new $proxyClass($executorFactory);
        $result = $proxy->getOrder('ORD-001');

        // 4. Assert
        $this->assertIsArray($result);
        $order = \kuiper\rpc\client\tests\fixtures\Order::fromArray($result);
        $this->assertEquals('ORD-001', $order->orderId);
        $this->assertEquals('completed', $order->status);
        $this->assertEquals(99.99, $order->amount);
    }

    public function testCreateOrderEndToEnd(): void
    {
        $createOrder = new \kuiper\rpc\client\tests\fixtures\CreateOrder('PROD-001', 2, 49.99);

        $httpClient = $this->createMock(ClientInterface::class);
        $httpClient->method('send')->willReturn(
            new Response(200, [], json_encode([
                'jsonrpc' => '2.0',
                'result' => [12345],  // result 必须为数组
                'id' => 1,
            ]))
        );

        $transporter = new GuzzleHttpTransporter($httpClient);
        $handler = new DefaultRpcRequestHandler($transporter, new CodecRegistry([new HttpJsonRpcCodec()]));
        $executorFactory = new RpcExecutorFactory($handler, [], new RpcRequestFactory());
        $proxyGenerator = new ProxyGenerator($executorFactory);
        $generated = $proxyGenerator->generate(\kuiper\rpc\client\tests\fixtures\OrderServiceInterface::class);

        $generated->eval();
        $proxyClass = $generated->getClassName();
        $proxy = new $proxyClass($executorFactory);
        $result = $proxy->createOrder($createOrder);

        $this->assertEquals(12345, $result);
    }

    public function testRpcErrorThrowsException(): void
    {
        $httpClient = $this->createMock(ClientInterface::class);
        $httpClient->method('send')->willReturn(
            new Response(200, [], json_encode([
                'jsonrpc' => '2.0',
                'error' => [
                    'code' => -32600,
                    'message' => 'Invalid Request',
                ],
                'id' => 1,
            ]))
        );

        $transporter = new GuzzleHttpTransporter($httpClient);
        $handler = new DefaultRpcRequestHandler($transporter, new CodecRegistry([new HttpJsonRpcCodec()]));
        $executorFactory = new RpcExecutorFactory($handler, [], new RpcRequestFactory());
        $proxyGenerator = new ProxyGenerator($executorFactory);
        $generated = $proxyGenerator->generate(\kuiper\rpc\client\tests\fixtures\OrderServiceInterface::class);

        $generated->eval();
        $proxyClass = $generated->getClassName();
        $proxy = new $proxyClass($executorFactory);

        $this->expectException(\kuiper\rpc\exception\RpcResponseException::class);
        $proxy->getOrder('ORD-001');
    }
}
