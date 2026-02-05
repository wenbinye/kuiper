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
use kuiper\web\middleware\RateLimit;
use kuiper\web\ratelimit\KeyResolver;
use kuiper\web\ratelimit\RateLimiterInterface;
use Psr\Container\ContainerInterface;
use Psr\Http\Server\MiddlewareInterface;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD)]
class RateLimit extends AbstractMiddlewareFactory
{
    public function __construct(
        private readonly int $limit = 100,
        private readonly int $window = 60,
        private readonly string $strategy = KeyResolver::STRATEGY_IP,
        private readonly bool $includeMethod = false,
    ) {
        parent::__construct(512);
    }

    public function create(ContainerInterface $container): MiddlewareInterface
    {
        return new RateLimit(
            $container->get(RateLimiterInterface::class),
            new KeyResolver($this->strategy, $this->includeMethod),
            $this->limit,
            $this->window
        );
    }
}
