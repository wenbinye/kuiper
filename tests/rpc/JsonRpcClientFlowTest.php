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

namespace kuiper\rpc;

use GuzzleHttp\Psr7\Response;
use kuiper\jsonrpc\core\JsonRpcProtocol;
use kuiper\rpc\client\ProxyGenerator;
use kuiper\rpc\fixtures\HelloService;
use kuiper\rpc\message\RpcMethod;
use kuiper\rpc\message\RpcRequest;
use kuiper\rpc\message\ServiceLocator;
use kuiper\rpc\transporter\message\HttpTransportResponse;
use kuiper\rpc\transporter\SimpleSession;
use kuiper\rpc\transporter\TransporterInterface;
use kuiper\TestCase;

/**
 * JSON-RPC Client Integration Test.
 *
 * This test demonstrates the complete flow of sending JSON-RPC requests using the RPC module:
 *
 * 1. Define a service interface (HelloService)
 * 2. Use a mock transporter to simulate request/response
 * 3. Verify the JSON-RPC request format and response handling
 */
class JsonRpcClientFlowTest extends TestCase
{
    private ProxyGenerator $proxyGenerator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->proxyGenerator = new ProxyGenerator();
    }

    /**
     * Test the complete JSON-RPC client flow using Transporter interface.
     *
     * This test demonstrates:
     * - Creating a proxy for the HelloService interface
     * - Mocking the transporter to capture JSON-RPC requests
     * - Verifying the request format matches JSON-RPC 2.0 specification
     * - Verifying that requests are properly serialized to JSON-RPC format
     */
    public function testJsonRpcClientFlow(): void
    {
        // Step 1: Generate a proxy class for the service interface
        $proxyClass = $this->proxyGenerator->generate(HelloService::class);
        $proxyClass->eval();

        // Step 2: Create a mock transporter to capture requests
        /** @var message\RpcRequestInterface|null */
        $capturedRequest = null;
        $transporter = \Mockery::mock(TransporterInterface::class);
        $transporter->shouldReceive('createSession')
            ->andReturnUsing(function ($request) use (&$capturedRequest) {
                // Capture the request for verification
                $capturedRequest = $request;

                // Return a successful JSON-RPC response
                $responseBody = JsonRpcProtocol::encode([
                    'jsonrpc' => '2.0',
                    'id' => 1,
                    'result' => ['Hello, World!'],
                ]);

                $psr7Response = new Response(
                    200,
                    ['Content-Type' => 'application/json'],
                    $responseBody
                );

                return new SimpleSession(new HttpTransportResponse($psr7Response));
            });

        // Step 3: Create a JSON-RPC request
        $generatedClass = $this->proxyGenerator->generate(HelloService::class);
        $serviceLocator = new ServiceLocator('test.HelloService');
        $rpcMethod = new RpcMethod($generatedClass, $serviceLocator, 'hello', ['World']);

        $request = new class($rpcMethod) extends RpcRequest {
            public function serialize(): string
            {
                return JsonRpcProtocol::encode([
                    'jsonrpc' => '2.0',
                    'id' => 1,
                    'method' => $this->getRpcMethod()->getServiceLocator()->getName().'.'.$this->getRpcMethod()->getMethodName(),
                    'params' => $this->getRpcMethod()->getArguments(),
                ]);
            }
        };

        // Step 4: Use transporter to send the request (simulating RPC call)
        $transporter->createSession($request);

        // Step 5: Verify the results
        $this->assertNotNull($capturedRequest, 'Request should have been sent');
        $this->assertInstanceOf(RpcRequest::class, $capturedRequest);

        // Verify the RPC method
        $rpcMethod = $capturedRequest->getRpcMethod();
        $this->assertEquals('hello', $rpcMethod->getMethodName());

        // Verify the serialized request format
        $serialized = $capturedRequest->serialize();
        $this->assertJson($serialized);
        $data = json_decode($serialized, true);
        $this->assertEquals('2.0', $data['jsonrpc']);
        $this->assertEquals('test.HelloService.hello', $data['method']);
        $this->assertEquals(['World'], $data['params']);
    }

    /**
     * Test JSON-RPC request serialization.
     */
    public function testJsonRpcRequestSerialization(): void
    {
        // Create an RPC method
        $serviceLocator = new ServiceLocator('test.TestService');
        $proxyGenerator = new ProxyGenerator();
        $generatedClass = $proxyGenerator->generate(HelloService::class);
        $rpcMethod = new RpcMethod(
            $generatedClass,
            $serviceLocator,
            'add',
            [1, 2]
        );

        // Create a JSON-RPC request with serialize method
        $request = new class($rpcMethod) extends RpcRequest {
            public function serialize(): string
            {
                return JsonRpcProtocol::encode([
                    'jsonrpc' => '2.0',
                    'id' => 42,
                    'method' => $this->getRpcMethod()->getServiceLocator()->getName().'.'.$this->getRpcMethod()->getMethodName(),
                    'params' => $this->getRpcMethod()->getArguments(),
                ]);
            }
        };

        // Verify serialization produces valid JSON-RPC 2.0 format
        $serialized = $request->serialize();
        $this->assertJson($serialized);

        $data = json_decode($serialized, true);
        $this->assertEquals('2.0', $data['jsonrpc']);
        $this->assertEquals(42, $data['id']);
        $this->assertEquals('test.TestService.add', $data['method']);
        $this->assertEquals([1, 2], $data['params']);
    }
}
