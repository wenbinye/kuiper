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

namespace kuiper\rpc\client\middleware;

use kuiper\rpc\client\RequestHandlerInterface;
use kuiper\rpc\exception\ConnectionException;
use kuiper\rpc\exception\RequestException;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponseInterface;

/**
 * @todo implement with kuiper/resilience RetryFactory
 *
 * @see https://github.com/kuiper-framework/resilience
 */
class Retry implements MiddlewareInterface
{
    public function __construct(
        private readonly int $maxAttempts = 3,
        private readonly int $waitMs = 100,
    ) {
    }

    public function process(RpcRequestInterface $request, RequestHandlerInterface $handler): RpcResponseInterface
    {
        $lastException = null;
        for ($attempt = 1; $attempt <= $this->maxAttempts; ++$attempt) {
            try {
                return $handler->handle($request);
            } catch (ConnectionException|RequestException $e) {
                $lastException = $e;
                if ($attempt < $this->maxAttempts) {
                    usleep($this->waitMs * 1000);
                    continue;
                }
            }
        }
        throw $lastException ?? new \RuntimeException('Retry exhausted');
    }
}
