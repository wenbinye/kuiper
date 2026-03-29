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
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;

class AccessLog implements MiddlewareInterface, LoggerAwareInterface
{
    use LoggerAwareTrait;

    public function __construct(
        private readonly string $loggerName = 'rpc.access',
    ) {
    }

    public function process(RpcRequestInterface $request, RequestHandlerInterface $handler): RpcResponseInterface
    {
        $endpoint = $request->getEndpoint();
        $method = $request->getRpcMethod();
        $serviceLocator = $method->getServiceLocator();
        $startTime = microtime(true);

        try {
            $response = $handler->handle($request);
            $duration = (microtime(true) - $startTime) * 1000;

            $this->logger->info('rpc request', [
                'endpoint' => $endpoint ? $endpoint->getAddress() : 'unknown',
                'service' => $serviceLocator->getName(),
                'method' => $method->getMethodName(),
                'duration_ms' => round($duration, 2),
                'success' => null === $response->getError(),
            ]);

            return $response;
        } catch (\Throwable $error) {
            $duration = (microtime(true) - $startTime) * 1000;

            $this->logger->error('rpc request failed', [
                'endpoint' => $endpoint ? $endpoint->getAddress() : 'unknown',
                'service' => $serviceLocator->getName(),
                'method' => $method->getMethodName(),
                'duration_ms' => round($duration, 2),
                'error' => $error->getMessage(),
            ]);

            throw $error;
        }
    }
}
