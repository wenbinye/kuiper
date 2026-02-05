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

namespace kuiper\web\middleware;

use kuiper\web\ratelimit\KeyResolverInterface;
use kuiper\web\ratelimit\RateLimiterInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * 速率限制中间件.
 */
class RateLimit implements MiddlewareInterface
{
    public const HEADER_LIMIT = 'X-RateLimit-Limit';
    public const HEADER_REMAINING = 'X-RateLimit-Remaining';
    public const HEADER_RESET = 'X-RateLimit-Reset';

    public function __construct(
        private readonly RateLimiterInterface $limiter,
        private readonly KeyResolverInterface $keyResolver,
        private readonly int $limit = 100,
        private readonly int $window = 60,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $key = $this->keyResolver->resolve($request);
        $info = $this->limiter->limit($request, $key, $this->limit, $this->window);

        if (!$info->isAllowed()) {
            throw new \kuiper\web\exception\HttpRateLimitExceededException($request, 'Rate limit exceeded', $info->getReset());
        }

        $response = $handler->handle($request);

        return $response
            ->withHeader(self::HEADER_LIMIT, (string) $info->getLimit())
            ->withHeader(self::HEADER_REMAINING, (string) $info->getRemaining())
            ->withHeader(self::HEADER_RESET, (string) $info->getReset());
    }
}
