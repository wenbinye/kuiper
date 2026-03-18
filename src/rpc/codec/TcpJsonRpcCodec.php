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
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\transporter\message\TcpTransportRequest;
use kuiper\rpc\transporter\message\TransportRequestInterface;
use kuiper\rpc\transporter\message\TransportResponseInterface;

/**
 * TCP 传输层 JSON-RPC 编解码器.
 *
 * 将 RPC 请求编码为 TCP 传输层的 JSON 字符串（以 \r\n 结尾），
 * 解析 TCP 响应中的 JSON-RPC 数据
 */
class TcpJsonRpcCodec extends AbstractJsonRpcCodec
{
    /**
     * {@inheritDoc}
     */
    public function encode(RpcRequestInterface $request): TransportRequestInterface
    {
        $data = $this->buildJsonRpcData($request);
        $content = JsonRpcProtocol::encode($data);

        $transportRequest = new TcpTransportRequest($content);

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
