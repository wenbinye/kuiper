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

use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\transporter\message\TransportResponseInterface;

/**
 * JSON-RPC 2.0 协议解码器.
 */
class JsonRpcDecoder implements RpcDecoderInterface
{
    public function decode(TransportResponseInterface $response, RpcResponseInterface $rpcResponse): RpcResponseInterface
    {
        $data = $response->getContent();
        $decoded = json_decode($data, true);

        if (JSON_ERROR_NONE !== json_last_error()) {
            return $rpcResponse->withError(new \RuntimeException('Invalid JSON: '.json_last_error_msg()));
        }

        if (isset($decoded['error'])) {
            $error = $decoded['error'];
            $exception = new \RuntimeException(
                $error['message'] ?? 'Unknown error',
                $error['code'] ?? -32000,
            );

            return $rpcResponse->withError($exception);
        }

        if (isset($decoded['result'])) {
            return $rpcResponse->withResult($decoded['result']);
        }

        return $rpcResponse->withError(new \RuntimeException('Invalid JSON-RPC response: missing result or error'));
    }
}
