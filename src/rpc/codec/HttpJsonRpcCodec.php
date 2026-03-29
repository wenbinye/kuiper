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

use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\transporter\message\HttpTransportRequest;
use kuiper\rpc\transporter\message\HttpTransportResponse;
use kuiper\rpc\transporter\message\TransportRequestInterface;
use kuiper\rpc\transporter\message\TransportResponseInterface;

class HttpJsonRpcCodec extends AbstractJsonRpcCodec
{
    public function supports(string $protocol, string $serialization): bool
    {
        return parent::supports($protocol, $serialization) && 'http' === $protocol;
    }

    protected function createTransportRequest(string $content): TransportRequestInterface
    {
        return new HttpTransportRequest(
            'http://127.0.0.1:8080',
            'POST',
            $content,
            ['Content-Type' => 'application/json']
        );
    }

    public function encodeRequest(RpcRequestInterface $request): TransportRequestInterface
    {
        $endpoint = $request->getEndpoint();
        $uri = $endpoint ? (string) $endpoint : 'http://127.0.0.1:8080';
        $data = $this->buildJsonRpcData($request);
        $content = json_encode($data, JSON_THROW_ON_ERROR);

        return new HttpTransportRequest(
            $uri,
            'POST',
            $content,
            ['Content-Type' => 'application/json']
        );
    }

    public function encodeResponse(RpcResponseInterface $message): TransportResponseInterface
    {
        $data = ['jsonrpc' => '2.0'];
        if (null !== $message->getError()) {
            $data['error'] = [
                'code' => -32603,
                'message' => $message->getError()->getMessage(),
            ];
        } else {
            $data['result'] = $message->getResult();
        }
        $content = json_encode($data, JSON_THROW_ON_ERROR);

        return new HttpTransportResponse(200, $content, ['Content-Type' => 'application/json']);
    }

    public function decodeRequest(TransportRequestInterface $message): RpcRequestInterface
    {
        if (!$message instanceof HttpTransportRequest) {
            throw new \InvalidArgumentException('HttpJsonRpcCodec can only decode HttpTransportRequest');
        }
        $data = json_decode($message->getContent(), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data) || !isset($data['method'])) {
            throw new \InvalidArgumentException('Invalid JSON-RPC request');
        }

        return $this->parseJsonRpcRequest($data);
    }

    public function decodeResponse(TransportResponseInterface $message, ?RpcRequestInterface $request = null): RpcResponseInterface
    {
        if (!$message instanceof HttpTransportResponse) {
            throw new \InvalidArgumentException('HttpJsonRpcCodec can only decode HttpTransportResponse');
        }
        $data = json_decode($message->getContent(), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new \InvalidArgumentException('Invalid JSON-RPC response');
        }

        if (null === $request) {
            throw new \InvalidArgumentException('HttpJsonRpcCodec decodeResponse requires RpcRequestInterface');
        }

        return $this->parseJsonRpcResponse($data, $request);
    }
}
