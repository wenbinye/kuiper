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

/**
 * JSON-RPC 2.0 协议解码器.
 */
class JsonRpcDecoder implements RpcDecoderInterface
{
    public function decode(string $data, RpcResponseInterface $response): RpcResponseInterface
    {
        $decoded = json_decode($data, true);

        if (JSON_ERROR_NONE !== json_last_error()) {
            return $response->withError(new \RuntimeException('Invalid JSON: '.json_last_error_msg()));
        }

        if (isset($decoded['error'])) {
            $error = $decoded['error'];
            $exception = new \RuntimeException(
                $error['message'] ?? 'Unknown error',
                $error['code'] ?? -32000,
            );

            return $response->withError($exception);
        }

        if (isset($decoded['result'])) {
            return $response->withResult($decoded['result']);
        }

        return $response->withError(new \RuntimeException('Invalid JSON-RPC response: missing result or error'));
    }
}
