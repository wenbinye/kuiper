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

namespace kuiper\rpc\client;

use kuiper\rpc\middleware\MiddlewareInterface;

class RpcExecutorFactory implements RpcExecutorFactoryInterface
{
    /**
     * @param MiddlewareInterface[] $middlewares
     */
    public function __construct(
        private readonly RequestHandlerInterface $handler,
        private readonly array $middlewares = [],
        private readonly ?RpcRequestFactoryInterface $rpcRequestFactory = null,
    ) {
    }

    public function createExecutor(object $proxy, string $method, array $args): RpcExecutorInterface
    {
        $factory = $this->rpcRequestFactory ?? new RpcRequestFactory();

        return new RpcExecutor(
            $this->handler,
            $factory->createRequest($proxy, $method, $args),
            $this->middlewares
        );
    }
}
