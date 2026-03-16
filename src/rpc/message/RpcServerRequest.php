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

namespace kuiper\rpc\message;

class RpcServerRequest extends RpcRequest implements RpcServerRequestInterface
{
    private array $serverParams = [];

    public function __construct(
        RpcMethodInterface $rpcMethod,
        array $attributes = [],
        array $parameters = [],
        ?ServiceLocatorInterface $serviceLocator = null,
    ) {
        parent::__construct($rpcMethod, $attributes, $parameters, $serviceLocator);
    }

    public function getServerParams(): array
    {
        return $this->serverParams;
    }

    public function withServerParams(array $serverParams): static
    {
        $new = clone $this;
        $new->serverParams = $serverParams;

        return $new;
    }
}
