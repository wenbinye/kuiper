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

use GuzzleHttp\Psr7\Request;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\transporter\message\HttpTransportRequest;
use kuiper\rpc\transporter\message\TransportRequestInterface;
use kuiper\rpc\transporter\message\TransportResponseInterface;

/**
 * HTTP 传输层 JSON-RPC 编解码器.
 *
 * 将 RPC 请求编码为 HTTP POST 请求，解析 HTTP 响应中的 JSON-RPC 数据
 */
class HttpJsonRpcCodec extends AbstractJsonRpcCodec
{
    public function __construct(
        private readonly string $baseUri = '',
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function encode(RpcRequestInterface $request): TransportRequestInterface
    {
        $data = $this->buildJsonRpcData($request);
        $jsonBody = json_encode($data, JSON_THROW_ON_ERROR);

        $headers = [
            'Content-Type' => 'application/json',
            'Content-Length' => strlen($jsonBody),
        ];

        $uri = $this->baseUri ?: ((string) $request->getEndpoint() ?: '/');
        $psr7Request = new Request('POST', $uri, $headers, $jsonBody);

        $transportRequest = new HttpTransportRequest($psr7Request);

        // 将 endpoint 信息存入 metadata
        $metadata = [];
        $endpoint = $request->getEndpoint();
        if (null !== $endpoint) {
            $metadata['endpoint'] = $endpoint;
        }

        return $transportRequest->withMetadata($metadata);
    }

    /**
     * {@inheritDoc}
     */
    public function decode(TransportResponseInterface $response, RpcResponseInterface $rpcResponse): RpcResponseInterface
    {
        return $this->parseJsonRpcResponse($response, $rpcResponse);
    }
}
