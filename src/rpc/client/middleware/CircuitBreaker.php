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
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponseInterface;

/**
 * @todo implement with kuiper/resilience CircuitBreakerFactory
 *
 * @see https://github.com/kuiper-framework/resilience
 */
class CircuitBreaker implements MiddlewareInterface
{
    private int $failureCount = 0;
    private int $successCount = 0;
    private bool $open = false;
    private float $lastFailureTime = 0;

    public function __construct(
        private readonly string $serviceName,
        private readonly int $failureThreshold = 5,
        private readonly int $recoveryTimeout = 30,
    ) {
    }

    public function process(RpcRequestInterface $request, RequestHandlerInterface $handler): RpcResponseInterface
    {
        if ($this->open) {
            if (time() - $this->lastFailureTime > $this->recoveryTimeout) {
                $this->open = false;
                $this->failureCount = 0;
            } else {
                throw new \RuntimeException("Circuit breaker open for {$this->serviceName}");
            }
        }

        try {
            $response = $handler->handle($request);
            ++$this->successCount;

            return $response;
        } catch (\Throwable $e) {
            ++$this->failureCount;
            $this->lastFailureTime = time();
            if ($this->failureCount >= $this->failureThreshold) {
                $this->open = true;
            }
            throw $e;
        }
    }
}
