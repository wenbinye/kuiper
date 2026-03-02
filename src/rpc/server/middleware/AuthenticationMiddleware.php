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

use kuiper\rpc\exception\AuthenticationException;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\middleware\MiddlewareInterface;
use kuiper\rpc\RpcRequestHandlerInterface;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * JWT 认证中间件.
 *
 * 验证 RPC 请求中的 JWT token
 */
class AuthenticationMiddleware implements MiddlewareInterface, LoggerAwareInterface
{
    use LoggerAwareTrait;

    /**
     * HTTP 头中的认证字段名.
     */
    private const AUTH_HEADER = 'Authorization';

    /**
     * Bearer token 前缀.
     */
    private const BEARER_PREFIX = 'Bearer ';

    public function __construct(
        private readonly string $secret,
        private readonly string $algorithm = 'HS256',
        private readonly int $leeway = 0,
        ?LoggerInterface $logger = null,
    ) {
        $this->logger = $logger ?? new NullLogger();
    }

    /**
     * {@inheritdoc}
     */
    public function process(RpcRequestInterface $request, RpcRequestHandlerInterface $handler): RpcRequestInterface
    {
        $token = $this->extractToken($request);

        if (empty($token)) {
            $this->logger?->warning('Authentication failed: Missing token');

            throw new AuthenticationException('Missing authentication token');
        }

        try {
            $payload = $this->verifyToken($token);
            $this->logger?->debug('Authentication successful', ['user_id' => $payload['sub'] ?? 'unknown']);

            // 将认证信息附加到请求
            return $handler->handle($request->withAttribute('auth.payload', $payload));
        } catch (AuthenticationException $e) {
            $this->logger?->warning('Authentication failed', [
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * 从 HTTP 请求中提取 JWT token.
     */
    private function extractToken(RpcRequestInterface $request): ?string
    {
        $authHeader = $request->getHeaderLine(self::AUTH_HEADER);

        if (empty($authHeader)) {
            return null;
        }

        // 检查是否为 Bearer token
        if (!str_starts_with($authHeader, self::BEARER_PREFIX)) {
            $this->logger?->warning('Invalid authorization header format', [
                'header' => substr($authHeader, 0, 20).'...',
            ]);

            return null;
        }

        return substr($authHeader, strlen(self::BEARER_PREFIX));
    }

    /**
     * 验证 JWT token.
     *
     * @throws AuthenticationException
     */
    private function verifyToken(string $token): array
    {
        $parts = explode('.', $token);

        if (3 !== count($parts)) {
            throw new AuthenticationException('Invalid token format');
        }

        [$headerB64, $payloadB64, $signatureB64] = $parts;

        // 解码 header
        $header = $this->base64UrlDecode($headerB64);
        $headerData = json_decode($header, true);

        if (!is_array($headerData) || !isset($headerData['alg'])) {
            throw new AuthenticationException('Invalid token header');
        }

        // 验证算法
        if ($headerData['alg'] !== $this->algorithm) {
            throw new AuthenticationException('Token algorithm mismatch');
        }

        // 验证签名
        $expectedSignature = $this->sign($headerB64.'.'.$payloadB64, $this->secret, $headerData['alg']);

        if (!hash_equals($signatureB64, $expectedSignature)) {
            throw new AuthenticationException('Invalid token signature');
        }

        // 解码 payload
        $payload = $this->base64UrlDecode($payloadB64);
        $payloadData = json_decode($payload, true);

        if (!is_array($payloadData)) {
            throw new AuthenticationException('Invalid token payload');
        }

        // 验证过期时间
        $now = time() + $this->leeway;
        if (isset($payloadData['exp']) && $payloadData['exp'] < $now) {
            throw new AuthenticationException('Token expired');
        }

        // 验证生效时间
        if (isset($payloadData['nbf']) && $payloadData['nbf'] > $now) {
            throw new AuthenticationException('Token not yet valid');
        }

        // 验证签发时间
        if (isset($payloadData['iat']) && $payloadData['iat'] > $now) {
            throw new AuthenticationException('Token issued in the future');
        }

        return $payloadData;
    }

    /**
     * 生成签名.
     */
    private function sign(string $data, string $secret, string $algorithm): string
    {
        return match ($algorithm) {
            'HS256' => $this->base64UrlEncode(hash_hmac('sha256', $data, $secret, true)),
            'HS384' => $this->base64UrlEncode(hash_hmac('sha384', $data, $secret, true)),
            'HS512' => $this->base64UrlEncode(hash_hmac('sha512', $data, $secret, true)),
            default => throw new AuthenticationException('Unsupported algorithm: '.$algorithm),
        };
    }

    /**
     * Base64 URL 安全解码.
     */
    private function base64UrlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/').str_repeat('=', 3 - (3 + strlen($data)) % 4), true);
    }

    /**
     * Base64 URL 安全编码.
     */
    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
