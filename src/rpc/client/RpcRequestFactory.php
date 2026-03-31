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

use kuiper\reflection\ReflectionDocBlockFactoryInterface;
use kuiper\rpc\attribute\RpcClient;
use kuiper\rpc\message\RpcMethod;
use kuiper\rpc\message\RpcRequest;
use kuiper\rpc\message\ServiceLocatorImpl;
use kuiper\serializer\SerializerInterface;

/**
 * Default implementation of RpcRequestFactoryInterface.
 * Extracts RpcClient attribute from the proxy and builds the RpcRequest.
 */
class RpcRequestFactory implements RpcRequestFactoryInterface
{
    public function __construct(
        private readonly SerializerInterface $serializer,
        private readonly ?ReflectionDocBlockFactoryInterface $reflectionDocBlockFactory = null,
    ) {
    }

    public function createRequest(object $proxy, string $method, array $args): \kuiper\rpc\message\RpcRequestInterface
    {
        $rpcClient = $this->getRpcClientAttribute($proxy);
        $serviceLocator = new ServiceLocatorImpl(
            $rpcClient->getService(),
            $rpcClient->getNs(),
            $rpcClient->getVersion()
        );

        // 序列化 DTO 参数
        $serializedArgs = [];
        foreach ($args as $name => $value) {
            $serializedArgs[$name] = $this->serializeArgument($value);
        }

        $rpcMethod = new RpcMethod($proxy, $serviceLocator, $method, $serializedArgs);
        $request = new RpcRequest($rpcMethod);

        $serialization = $rpcClient->getSerialization();
        if (!empty($serialization) && 'jsonrpc' !== $serialization) {
            $request = $request->withAttribute('serialization', $serialization);
        }

        return $request;
    }

    protected function getRpcClientAttribute(object $proxy): RpcClient
    {
        $reflectionClass = new \ReflectionClass($proxy);
        $attributes = $reflectionClass->getAttributes(RpcClient::class, \ReflectionAttribute::IS_INSTANCEOF);
        if (empty($attributes)) {
            return new RpcClient();
        }

        return $attributes[0]->newInstance();
    }

    private function serializeArgument(mixed $value): mixed
    {
        // 标量和 null 直接返回
        if (null === $value || is_scalar($value) || is_array($value)) {
            return $value;
        }

        // 对象调用 Serializer::normalize
        return $this->serializer->normalize($value);
    }
}
