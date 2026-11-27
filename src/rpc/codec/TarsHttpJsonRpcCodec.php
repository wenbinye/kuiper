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
use kuiper\rpc\message\RpcResponse;
use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\transporter\message\HttpTransportResponse;
use kuiper\rpc\transporter\message\TransportRequestInterface;
use kuiper\rpc\transporter\message\TransportResponseInterface;

/**
 * TARS RPC 在 HTTP 上的报文格式.
 *
 * TARS 的 rpc 协议并不完全符合 JSON-RPC 2.0 规范，这里按 TARS 语义定制：
 *
 *  - **位置参数**：请求的 `params` 是位置数组（`["1.1.1.1"]`），不是按参数名的对象。
 *  - **多返回值**：`result` 不是 JSON-RPC 的单值，而是 `[返回值, ...out 参数]`。
 *    只有一个返回值时直接输出该值。
 *  - **多输出参数（out 参数）**：TARS 用引用参数（`&$errorMsg`、`&$count`）表达多输出，
 *    服务端把方法返回值与各 out 参数一起回传，客户端代理再用解构回填给调用方。
 *    启用 out 参数时服务端按参数名返回：`{"": 返回值, "errorMsg": ..., "count": ...}`，
 *    也兼容按位置返回的 `[返回值, out1, out2]`。
 *  - **二进制字段（vector<byte>）**：TARS 生成的结构体用
 *    {@see \kuiper\serializer\BinaryString} 承载二进制，JSON 中以 base64 字符串传输。
 *  - **业务错误码**：`error.code` 使用业务异常的 code（如 `1011400`），而非 JSON-RPC 标准码。
 *
 *  - **@extended**：请求中携带的 `@extended` 原样回显到响应，供客户端透传上下文。
 *
 * 需要严格 JSON-RPC 2.0 语义（`params` 按名、`result` 为单值、标准错误码）时使用
 * {@see HttpJsonRpcCodec}。客户端通过 `#[RpcClient(serialization: 'tars')]` 选用本 codec。
 */
class TarsHttpJsonRpcCodec extends HttpJsonRpcCodec
{
    /**
     * TARS 报文格式的别称（`v08` / `legacy-v08` 是 kuiper v0.8 时代的名字）.
     */
    private const SERIALIZATIONS = ['tars', 'v08', 'legacy-v08'];

    /**
     * 是否是 TARS 报文格式的名称.
     */
    public static function isTarsSerialization(string $serialization): bool
    {
        return in_array($serialization, self::SERIALIZATIONS, true);
    }

    /**
     * {@inheritdoc}
     *
     * 除 `jsonrpc` 外也接受 TARS 的别称，便于客户端按 serialization 选择 codec。
     */
    public function supports(string $protocol, string $serialization): bool
    {
        return in_array($protocol, ['http', 'https'], true)
            && ('jsonrpc' === $serialization || self::isTarsSerialization($serialization));
    }

    public function decodeRequest(TransportRequestInterface $message): RpcRequestInterface
    {
        $request = parent::decodeRequest($message);

        $data = json_decode($message->getContent(), true, 512, JSON_THROW_ON_ERROR);
        if (is_array($data) && array_key_exists('@extended', $data)) {
            $request = $request->withAttribute('jsonrpc.extended', $data['@extended']);
        }

        return $request;
    }

    /**
     * @return array<mixed>
     */
    protected function buildJsonRpcData(RpcRequestInterface $request): array
    {
        $data = parent::buildJsonRpcData($request);

        // TARS 的 params 是位置参数；out 参数由代理剔除，不会出现在实参里
        $arguments = $request->getRpcMethod()->getArguments();
        $data['params'] = array_is_list($arguments) ? $arguments : array_values($arguments);

        $extended = $request->getAttribute('jsonrpc.extended');
        if (null !== $extended) {
            $data['@extended'] = $extended;
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function parseJsonRpcResponse(array $data, RpcRequestInterface $request): RpcResponseInterface
    {
        if (array_key_exists('@extended', $data)) {
            $request = $request->withAttribute('jsonrpc.extended', $data['@extended']);
        }

        if (isset($data['error'])) {
            return parent::parseJsonRpcResponse($data, $request);
        }

        return new RpcResponse($request, $this->parseResult($data['result'] ?? null, $request));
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
                'code' => $this->resolveErrorCode($error),
                'message' => $error->getMessage(),
            ];
        } else {
            $data['result'] = $this->encodeResult($message->getResult());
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

    /**
     * 解析 TARS 响应的 result：还原成内部的 [返回值, ...out 参数].
     *
     * @return array<int|string, mixed>
     */
    private function parseResult(mixed $result, RpcRequestInterface $request): array
    {
        if (!is_array($result)) {
            // 标量返回值包装成单个返回值；null 表示没有返回值
            return null === $result ? [] : [$result];
        }

        if (array_key_exists('', $result)) {
            // 按参数名返回的 out 参数：{"": 返回值, "errorMsg": ...}
            return $result;
        }

        if (array_is_list($result) && $this->hasOutParams($request)) {
            // 按位置返回的 out 参数：[返回值, out1, out2]
            return $result;
        }

        // 其余情况（对象、或方法本身返回的数组）都是单个返回值
        return [$result];
    }

    /**
     * 请求对应的方法是否声明了 out 参数（引用参数）.
     */
    private function hasOutParams(RpcRequestInterface $request): bool
    {
        $method = $request->getRpcMethod();

        $method = $request->getRpcMethod();
        if (!is_object($method->getTarget())) {
            return false;
        }

        try {
            $reflectionMethod = new \ReflectionMethod($method->getTarget(), $method->getMethodName());
        } catch (\ReflectionException) {
            return false;
        }

        foreach ($reflectionMethod->getParameters() as $parameter) {
            if ($parameter->isPassedByReference()) {
                return true;
            }
        }

        return false;
    }

    /**
     * 把内部结果数组编码为 TARS 的 result 字段.
     *
     * - 空结果 → null
     * - 单个返回值 → 直接输出该值（TARS 未启用 out 参数的常见形态）
     * - 多返回值/out 参数 → 输出完整数组；参数名键存在时保持名称
     *
     * @param array<int|string, mixed> $result
     */
    private function encodeResult(array $result): mixed
    {
        if ([] === $result) {
            return null;
        }

        // out 参数场景按参数名返回：{"": ret, "errorMsg": ..., "count": ...}
        if (isset($result['']) || !array_is_list($result)) {
            return $result;
        }

        return 1 === count($result) ? $result[0] : $result;
    }

    /**
     * TARS 用业务错误码传递失败原因，标准 JSON-RPC 码仅在业务码缺失时兜底.
     */
    private function resolveErrorCode(\Throwable $error): int
    {
        if ($error instanceof JsonRpcServerException) {
            $previous = $error->getPrevious();
            if (null !== $previous && 0 !== $previous->getCode()) {
                return $previous->getCode();
            }

            return $error->getErrorCode()->value;
        }

        return 0 !== $error->getCode() ? $error->getCode() : JsonRpcErrorCode::INTERNAL_ERROR->value;
    }
}
