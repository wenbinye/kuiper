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

namespace kuiper\rpc\fixtures;

use kuiper\rpc\client\ProxyGenerator;
use kuiper\rpc\client\RpcRequestFactoryInterface;
use kuiper\rpc\message\RpcMethod;
use kuiper\rpc\message\RpcRequest;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\ServiceLocatorImpl;

class RpcRequestFactory implements RpcRequestFactoryInterface
{
    public function createRequest(object $proxy, string $method, array $args): RpcRequestInterface
    {
        $invokingMethod = new RpcMethod($proxy, new ServiceLocatorImpl(ProxyGenerator::getInterfaceName(get_class($proxy))), $method, $args);

        return new RpcRequest($invokingMethod);
    }
}
