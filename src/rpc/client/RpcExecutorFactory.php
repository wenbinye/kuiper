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

use kuiper\rpc\attribute\RpcClient;
use kuiper\rpc\message\RpcMethod;
use kuiper\rpc\message\RpcRequest;
use kuiper\rpc\message\ServiceLocatorImpl;

class RpcExecutorFactory implements RpcExecutorFactoryInterface
{
    /**
     * @param MiddlewareInterface[] $middlewares
     */
    public function __construct(
        private readonly RequestHandlerInterface $handler,
        private readonly array $middlewares = [],
    ) {
    }

    public function createExecutor(object $proxy, string $method, array $args): RpcExecutorInterface
    {
        $rpcClient = $this->getRpcClientAttribute($proxy);
        $serviceLocator = new ServiceLocatorImpl(
            $rpcClient->getService(),
            $rpcClient->getNs(),
            $rpcClient->getVersion()
        );
        $rpcMethod = new RpcMethod($proxy, $serviceLocator, $method, $args);
        $request = new RpcRequest($rpcMethod);

        $serialization = $rpcClient->getSerialization();
        if (!empty($serialization) && 'jsonrpc' !== $serialization) {
            $request = $request->withAttribute('serialization', $serialization);
        }

        return new RpcExecutor($this->handler, $request, $this->middlewares);
    }

    private function getRpcClientAttribute(object $proxy): RpcClient
    {
        $reflectionClass = new \ReflectionClass($proxy);
        $attributes = $reflectionClass->getAttributes(RpcClient::class, \ReflectionAttribute::IS_INSTANCEOF);
        if (empty($attributes)) {
            return new RpcClient();
        }

        return $attributes[0]->newInstance();
    }
}
