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

use kuiper\rpc\exception\JsonRpcServerException;
use kuiper\rpc\JsonRpcErrorCode;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\transporter\message\HttpTransportResponse;
use kuiper\rpc\transporter\message\TransportRequestInterface;
use kuiper\rpc\transporter\message\TransportResponseInterface;

/**
 * 兼容 kuiper v0.8 jsonrpc 客户端响应格式的 HTTP codec.
 *
 * 与 v0.9 默认格式的差异：
 *  - result 直接输出方法返回值，不再包一层数组
 *  - error.code 使用业务异常的 code
 *  - 回显请求中的 @extended 字段
 */
class LegacyHttpJsonRpcCodec extends HttpJsonRpcCodec
{
    public function decodeRequest(TransportRequestInterface $message): RpcRequestInterface
    {
        $request = parent::decodeRequest($message);

        $data = json_decode($message->getContent(), true, 512, JSON_THROW_ON_ERROR);
        if (is_array($data) && array_key_exists('@extended', $data)) {
            $request = $request->withAttribute('jsonrpc.extended', $data['@extended']);
        }

        return $request;
    }

    public function encodeResponse(RpcResponseInterface $message): TransportResponseInterface
    {
        $request = $message->getRequest();
        $data = ['jsonrpc' => '2.0'];

        $extended = $request->getAttribute('jsonrpc.extended');
        if (null !== $extended) {
            $data['@extended'] = $extended;
        }

        $error = $message->getError();
        if (null !== $error) {
            $data['error'] = [
                'code' => $error instanceof JsonRpcServerException
                    ? $error->getErrorCode()->value
                    : (0 !== $error->getCode() ? $error->getCode() : JsonRpcErrorCode::INTERNAL_ERROR->value),
                'message' => $error->getMessage(),
            ];
        } else {
            $result = $message->getResult();
            $data['result'] = $result[0] ?? null;
        }

        $id = $request->getAttribute('jsonrpc.id');
        if (null !== $id) {
            $data['id'] = $id;
        }

        return new HttpTransportResponse(
            200,
            json_encode($data, JSON_THROW_ON_ERROR),
            ['Content-Type' => 'application/json']
        );
    }
}
