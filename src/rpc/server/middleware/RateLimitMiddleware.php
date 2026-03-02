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

use kuiper\rpc\exception\RateLimitExceededException;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\middleware\MiddlewareInterface;
use kuiper\rpc\RpcRequestHandlerInterface;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * 速率限制中间件.
 *
 * 基于令牌桶算法实现请求速率限制，防止 DDoS 攻击
 */
class RateLimitMiddleware implements MiddlewareInterface, LoggerAwareInterface
{
    use LoggerAwareTrait;

    /**
     * 请求速率配置: [速率限制 => 令牌数].
     *
     * 例如: ['10/s' => 10, '100/m' => 100]
     * s=秒, m=分钟, h=小时, d=天
     */
    private const RATE_PATTERN = '/^(\d+)\/([smhd])$/';

    private const TIME_UNITS = [
        's' => 1,
        'm' => 60,
        'h' => 3600,
        'd' => 86400,
    ];

    /**
     * 存储每个客户端的令牌桶状态.
     *
     * @var array<string, TokenBucket>
     */
    private array $tokenBuckets = [];

    /**
     * 上次清理时间.
     */
    private int $lastCleanupTime;

    /**
     * 桶状态清理间隔（秒）.
     */
    private const CLEANUP_INTERVAL = 300;

    public function __construct(
        private readonly string $rate = '100/s',
        private readonly int $burst = 10,
        private readonly ?string $clientIdentifier = null,
        private readonly int $cleanupInterval = self::CLEANUP_INTERVAL,
        ?LoggerInterface $logger = null,
    ) {
        $this->logger = $logger ?? new NullLogger();
        $this->lastCleanupTime = time();
    }

    /**
     * {@inheritdoc}
     */
    public function process(RpcRequestInterface $request, RpcRequestHandlerInterface $handler): \kuiper\rpc\message\RpcResponseInterface
    {
        // 定期清理过期的桶状态
        $this->cleanupExpiredBuckets();

        // 获取客户端标识符
        $clientId = $this->getClientId($request);

        // 检查速率限制
        if (!$this->tryConsume($clientId)) {
            $this->logger?->warning('Rate limit exceeded', [
                'client_id' => $clientId,
                'rate' => $this->rate,
            ]);

            throw new RateLimitExceededException(sprintf('Rate limit exceeded: %s', $this->rate));
        }

        return $handler->handle($request);
    }

    /**
     * 尝试消费一个令牌.
     */
    private function tryConsume(string $clientId): bool
    {
        $bucket = $this->getOrCreateBucket($clientId);
        $now = microtime(true);

        // 计算需要补充的令牌数
        $elapsed = $now - $bucket->lastRefillTime;
        $tokensToAdd = (int) ($elapsed * $this->getRefillRate());

        // 补充令牌，但不超过容量
        $bucket->tokens = min($this->burst, $bucket->tokens + $tokensToAdd);
        $bucket->lastRefillTime = $now;

        // 尝试消费令牌
        if ($bucket->tokens >= 1) {
            --$bucket->tokens;

            return true;
        }

        return false;
    }

    /**
     * 获取或创建令牌桶.
     */
    private function getOrCreateBucket(string $clientId): TokenBucket
    {
        if (!isset($this->tokenBuckets[$clientId])) {
            $this->tokenBuckets[$clientId] = new TokenBucket(
                tokens: $this->burst,
                lastRefillTime: microtime(true)
            );
        }

        return $this->tokenBuckets[$clientId];
    }

    /**
     * 获取客户端标识符.
     */
    private function getClientId(RpcRequestInterface $request): string
    {
        // 如果指定了自定义标识符，使用它
        if (null !== $this->clientIdentifier) {
            return $request->getAttribute($this->clientIdentifier, 'default');
        }

        // 使用 IP 地址作为标识符
        $ip = $this->getClientIp($request);

        // 如果获取不到 IP，使用唯一 ID
        if (empty($ip)) {
            $ip = 'unknown';
        }

        return $ip;
    }

    /**
     * 获取客户端 IP 地址.
     */
    private function getClientIp(RpcRequestInterface $request): string
    {
        // 检查代理头
        $headers = [
            'X-Forwarded-For',
            'X-Real-IP',
            'CF-Connecting-IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP',
        ];

        foreach ($headers as $header) {
            $ip = $request->getHeaderLine($header);
            if (!empty($ip)) {
                // X-Forwarded-For 可能包含多个 IP，取第一个
                $ips = explode(',', $ip);

                return trim($ips[0]);
            }
        }

        // 回退到远程地址
        return $request->getAttribute('client_ip', 'unknown');
    }

    /**
     * 解析速率配置并获取补充速率（令牌/秒）.
     */
    private function getRefillRate(): float
    {
        if (!preg_match(self::RATE_PATTERN, $this->rate, $matches)) {
            throw new \InvalidArgumentException("Invalid rate format: {$this->rate}. Expected format: 10/s, 100/m, etc.");
        }

        [, $tokens, $unit] = $matches;
        $timeUnit = self::TIME_UNITS[$unit] ?? 1;

        return (int) $tokens / $timeUnit;
    }

    /**
     * 清理过期的令牌桶状态.
     */
    private function cleanupExpiredBuckets(): void
    {
        $now = time();

        if ($now - $this->lastCleanupTime < $this->cleanupInterval) {
            return;
        }

        $this->lastCleanupTime = $now;

        // 清理超过 1 小时未使用的桶
        $expirationTime = microtime(true) - 3600;
        foreach ($this->tokenBuckets as $clientId => $bucket) {
            if ($bucket->lastRefillTime < $expirationTime) {
                unset($this->tokenBuckets[$clientId]);
            }
        }

        $this->logger?->debug('Cleaned up expired token buckets', [
            'remaining_buckets' => count($this->tokenBuckets),
        ]);
    }
}

/**
 * 令牌桶内部类.
 *
 * @internal
 */
class TokenBucket
{
    public function __construct(
        public float $tokens,
        public float $lastRefillTime,
    ) {
    }
}
