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

use kuiper\rpc\exception\RpcResponseException;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponse;
use kuiper\rpc\message\RpcResponseInterface;

abstract class AbstractJsonRpcCodec implements RequestCodecInterface, ResponseCodecInterface
{
    public function supports(string $protocol, string $serialization): bool
    {
        return 'jsonrpc' === $serialization;
    }

    public function encodeRequest(RpcRequestInterface $request): \kuiper\rpc\transporter\message\TransportRequestInterface
    {
        $data = $this->buildJsonRpcData($request);
        $content = json_encode($data, JSON_THROW_ON_ERROR);

        return $this->createTransportRequest($content);
    }

    public function decodeRequest(\kuiper\rpc\transporter\message\TransportRequestInterface $message): RpcRequestInterface
    {
        $data = json_decode($message->getContent(), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data) || !isset($data['method'])) {
            throw new \InvalidArgumentException('Invalid JSON-RPC request');
        }

        return $this->parseJsonRpcRequest($data);
    }

    public function decodeResponse(\kuiper\rpc\transporter\message\TransportResponseInterface $message, ?RpcRequestInterface $request = null): RpcResponseInterface
    {
        if (null === $request) {
            throw new \InvalidArgumentException(get_class($this).' decodeResponse requires RpcRequestInterface');
        }
        $data = json_decode($message->getContent(), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new \InvalidArgumentException('Invalid JSON-RPC response');
        }

        return $this->parseJsonRpcResponse($data, $request);
    }

    protected function buildJsonRpcData(RpcRequestInterface $request): array
    {
        $method = $request->getRpcMethod();

        return [
            'jsonrpc' => '2.0',
            'method' => $method->getServiceLocator()->getName().'.'.$method->getMethodName(),
            'params' => $method->getArguments(),
            'id' => uniqid('kuiper_rpc_', true),
        ];
    }

    protected function parseJsonRpcResponse(array $data, RpcRequestInterface $request): RpcResponseInterface
    {
        if (isset($data['error'])) {
            $errorMessage = $data['error']['message'] ?? 'Unknown error';
            $errorCode = $data['error']['code'] ?? -32603;
            $errorData = $data['error']['data'] ?? null;
            $error = new RpcResponseException($errorCode, $errorData, $errorMessage, $errorCode);

            return new RpcResponse($request, [], $error);
        }

        return new RpcResponse($request, $data['result'] ?? []);
    }

    /**
     * Parse a JSON-RPC request into a RpcRequest.
     *
     * @param array $data
     */
    protected function parseJsonRpcRequest(array $data): RpcRequestInterface
    {
        $fullMethod = $data['method'] ?? '';
        $lastDot = strrpos($fullMethod, '.');
        $ns = false !== $lastDot ? substr($fullMethod, 0, $lastDot) : '';
        $methodName = false !== $lastDot ? substr($fullMethod, $lastDot + 1) : $fullMethod;
        $serviceLocator = new \kuiper\rpc\message\ServiceLocatorImpl($fullMethod, $ns, '1.0.0');
        $rpcMethod = new \kuiper\rpc\message\RpcMethod(
            $fullMethod,
            $serviceLocator,
            $methodName,
            $data['params'] ?? []
        );

        return new \kuiper\rpc\message\RpcRequest($rpcMethod);
    }

    /**
     * Create a transport request from encoded content.
     */
    abstract protected function createTransportRequest(string $content): \kuiper\rpc\transporter\message\TransportRequestInterface;
}
