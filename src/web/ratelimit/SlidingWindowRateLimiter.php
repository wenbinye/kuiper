<?php

declare(strict_types=1);

/*
 * This file is part of the Kuiper package.
 *
 * (c) Ye Wenbin <wenbinye@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace kuiper\web\ratelimit;

use kuiper\web\ratelimit\Storage\RateLimitStorageInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * 滑动窗口速率限制器.
 */
class SlidingWindowRateLimiter implements RateLimiterInterface
{
    public function __construct(
        private readonly RateLimitStorageInterface $storage,
    ) {
    }

    public function limit(ServerRequestInterface $request, string $key, int $limit, int $window): RateLimitInfo
    {
        $now = microtime(true);
        $windowStart = (int) floor($now / $window) * $window;

        $windowKey = $key.':'.$windowStart;
        $count = $this->storage->increment($windowKey, 1, $window);

        $remaining = max(0, $limit - $count);
        $allowed = $count <= $limit;
        $reset = (int) ceil($windowStart + $window);

        return new RateLimitInfo($allowed, $limit, $remaining, $reset);
    }
}
