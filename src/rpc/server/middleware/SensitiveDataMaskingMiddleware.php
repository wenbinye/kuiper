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

namespace kuiper\rpc\server\middleware;

use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\middleware\MiddlewareInterface;
use kuiper\rpc\RpcRequestHandlerInterface;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * 敏感数据脱敏中间件.
 *
 * 在日志记录前自动脱敏敏感字段，如密码、token 等
 */
class SensitiveDataMaskingMiddleware implements MiddlewareInterface, LoggerAwareInterface
{
    use LoggerAwareTrait;

    /**
     * 默认的敏感字段列表.
     */
    private const DEFAULT_SENSITIVE_FIELDS = [
        'password',
        'passwd',
        'secret',
        'token',
        'apiKey',
        'api_key',
        'accessToken',
        'access_token',
        'refreshToken',
        'refresh_token',
        'privateKey',
        'private_key',
        'creditCard',
        'credit_card',
        'ssn',
        'socialSecurityNumber',
    ];

    /**
     * 脱敏后的显示值.
     */
    private const MASK_VALUE = '***';

    public function __construct(
        private readonly array $sensitiveFields = self::DEFAULT_SENSITIVE_FIELDS,
        private readonly string $maskValue = self::MASK_VALUE,
        ?LoggerInterface $logger = null,
    ) {
        $this->logger = $logger ?? new NullLogger();
    }

    /**
     * {@inheritdoc}
     */
    public function process(RpcRequestInterface $request, RpcRequestHandlerInterface $handler): \kuiper\rpc\message\RpcResponseInterface
    {
        // 脱敏请求参数
        $maskedRequest = $this->maskRequestData($request);

        // 记录脱敏后的请求信息
        $this->logger?->info('RPC Request', [
            'method' => $maskedRequest->getRpcMethod()->getServiceLocator()->getName()
                .'::'.$maskedRequest->getRpcMethod()->getMethodName(),
            'params' => $this->maskArray($maskedRequest->getRpcMethod()->getArguments()),
        ]);

        return $handler->handle($maskedRequest);
    }

    /**
     * 脱敏请求数据.
     */
    private function maskRequestData(RpcRequestInterface $request): RpcRequestInterface
    {
        $rpcMethod = $request->getRpcMethod();
        $arguments = $this->maskArray($rpcMethod->getArguments());

        return $request->withRpcMethod($rpcMethod->withArguments($arguments));
    }

    /**
     * 递归脱敏数组中的敏感字段.
     *
     * @param mixed[] $data
     *
     * @return mixed[]
     */
    private function maskArray(array $data): array
    {
        $masked = [];
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                // 递归处理嵌套数组
                $masked[$key] = $this->maskArray($value);
            } elseif (is_string($value) && $this->isSensitiveField((string) $key)) {
                // 脱敏敏感字段
                $masked[$key] = $this->maskValue;
            } else {
                $masked[$key] = $value;
            }
        }

        return $masked;
    }

    /**
     * 检查字段名是否为敏感字段.
     */
    private function isSensitiveField(string $fieldName): bool
    {
        $normalizedFieldName = strtolower(preg_replace('/[A-Z]/', '_$0', $fieldName));

        foreach ($this->sensitiveFields as $sensitiveField) {
            if (str_contains($normalizedFieldName, strtolower($sensitiveField))) {
                return true;
            }
        }

        return false;
    }
}
