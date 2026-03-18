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
use kuiper\rpc\exception\ServerException;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\transporter\message\TransportRequestInterface;
use kuiper\rpc\transporter\message\TransportResponseInterface;

/**
 * 抽象 JSON-RPC 编解码器基类.
 *
 * 实现 CodecInterface 接口，提供 JSON-RPC 协议的共享编解码逻辑
 */
abstract class AbstractJsonRpcCodec implements CodecInterface
{
    /**
     * 生成请求 ID.
     */
    protected function generateRequestId(): int
    {
        return random_int(1, PHP_INT_MAX);
    }

    /**
     * 构建 JSON-RPC 请求数据.
     *
     * @param RpcRequestInterface $request RPC 请求对象
     *
     * @return array JSON-RPC 请求数组
     */
    protected function buildJsonRpcData(RpcRequestInterface $request): array
    {
        $method = $request->getRpcMethod();
        $serviceLocator = $method->getServiceLocator();
        $jsonRpcMethod = $serviceLocator->getName().'.'.$method->getMethodName();

        return [
            JsonRpcProtocol::JSONRPC => JsonRpcProtocol::VERSION,
            JsonRpcProtocol::METHOD => $jsonRpcMethod,
            JsonRpcProtocol::PARAMS => $method->getArguments(),
            JsonRpcProtocol::ID => $this->generateRequestId(),
        ];
    }

    /**
     * 解析 JSON-RPC 响应.
     *
     * @param TransportResponseInterface $response    传输层响应
     * @param RpcResponseInterface       $rpcResponse RPC 响应对象
     *
     * @return RpcResponseInterface 更新后的 RPC 响应
     *
     * @throws \JsonException JSON 解析失败
     */
    protected function parseJsonRpcResponse(
        TransportResponseInterface $response,
        RpcResponseInterface $rpcResponse,
    ): RpcResponseInterface {
        $content = $response->getContent();
        $data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);

        if (isset($data['error'])) {
            $error = $data['error'];
            $exception = new ServerException(
                $error['message'] ?? 'Unknown error',
                $error['code'] ?? -32000
            );

            return $rpcResponse->withError($exception);
        }

        return $rpcResponse->withResult($data['result'] ?? []);
    }

    /**
     * {@inheritDoc}
     */
    abstract public function encode(RpcRequestInterface $request): TransportRequestInterface;

    /**
     * {@inheritDoc}
     */
    abstract public function decode(TransportResponseInterface $response, RpcResponseInterface $rpcResponse): RpcResponseInterface;
}
