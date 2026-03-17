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

namespace kuiper\web\attribute;

use kuiper\web\middleware\AbstractMiddlewareFactory;
use kuiper\web\middleware\RateLimit as RateLimitMiddleware;
use kuiper\web\ratelimit\RequestKeyResolver;
use kuiper\web\ratelimit\RequestKeyResolverInterface;
use kuiper\web\ratelimit\RateLimiterInterface;
use Psr\Container\ContainerInterface;
use Psr\Http\Server\MiddlewareInterface;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD)]
class RateLimit extends AbstractMiddlewareFactory
{
    public function __construct(
        private readonly string $
        int $priority = 512,
    ) {
        parent::__construct($priority);
    }

    public function create(ContainerInterface $container): MiddlewareInterface
    {
        return new RateLimitMiddleware( $container->get(RateLimiterInterface::class) );
    }
}
