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
use kuiper\rpc\exception\ResolveAddressFailedException;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\servicediscovery\ServiceEndpoint;
use kuiper\rpc\servicediscovery\ServiceResolverInterface;
use kuiper\rpc\transporter\Endpoint;
use Psr\SimpleCache\CacheInterface;

class ServiceDiscovery implements MiddlewareInterface
{
    private array $endpoints = [];

    public function __construct(
        private readonly ServiceResolverInterface $serviceResolver,
        private readonly CacheInterface $cache,
        private readonly string $loadBalance = 'round_robin',
    ) {
    }

    public function process(RpcRequestInterface $request, RequestHandlerInterface $handler): RpcResponseInterface
    {
        $serviceLocator = $request->getRpcMethod()->getServiceLocator();

        try {
            $endpoint = $this->resolve($serviceLocator);
        } catch (\InvalidArgumentException $e) {
            throw new ResolveAddressFailedException($request, $e->getMessage(), $e->getCode(), $e);
        }

        return $handler->handle($request->withEndpoint($endpoint));
    }

    private function resolve(mixed $serviceLocator): Endpoint
    {
        $key = (string) $serviceLocator;

        // 尝试从缓存获取
        $cached = $this->cache->get($key);
        if ($cached instanceof ServiceEndpoint) {
            $endpoints = $cached->getEndpoints();
        } else {
            // 从服务发现解析
            $serviceEndpoint = $this->serviceResolver->resolve($serviceLocator);
            if (null === $serviceEndpoint || $serviceEndpoint->isEmpty()) {
                throw new \InvalidArgumentException("Cannot resolve service $key");
            }
            $endpoints = $serviceEndpoint->getEndpoints();
            $this->cache->set($key, $serviceEndpoint);
        }

        if (empty($endpoints)) {
            throw new \InvalidArgumentException("No endpoints available for $key");
        }

        // 负载均衡选择
        $selected = $this->selectEndpoint($endpoints);
        $this->endpoints[$key] = $selected;

        return $selected;
    }

    /**
     * @param Endpoint[] $endpoints
     */
    private function selectEndpoint(array $endpoints): Endpoint
    {
        if ('random' === $this->loadBalance) {
            return $endpoints[array_rand($endpoints)];
        }
        // 默认 round_robin，使用简单计数
        static $index = 0;

        return $endpoints[$index++ % count($endpoints)];
    }
}
