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

use kuiper\rpc\transporter\Endpoint;

class RpcRequest implements RpcRequestInterface
{
    private ?Endpoint $endpoint = null;

    public function __construct(
        private RpcMethodInterface $rpcMethod,
        private array $attributes = [],
        private array $parameters = [],
        private ?ServiceLocatorInterface $serviceLocator = null,
    ) {
    }

    public function getRpcMethod(): RpcMethodInterface
    {
        return $this->rpcMethod;
    }

    public function withRpcMethod(RpcMethodInterface $rpcMethod): static
    {
        $new = clone $this;
        $new->rpcMethod = $rpcMethod;

        return $new;
    }

    public function getEndpoint(): ?Endpoint
    {
        return $this->endpoint;
    }

    public function withEndpoint(Endpoint $endpoint): static
    {
        $new = clone $this;
        $new->endpoint = $endpoint;

        return $new;
    }

    public function getServiceLocator(): ServiceLocatorInterface
    {
        return $this->serviceLocator ?? new ServiceLocator('', '', '1.0');
    }

    public function serialize(): string
    {
        return json_encode([
            'method' => (string) $this->rpcMethod,
            'parameters' => $this->parameters,
        ], JSON_THROW_ON_ERROR);
    }

    public function getParameters(): array
    {
        return $this->parameters;
    }

    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function getAttribute(string $name, mixed $default = null): mixed
    {
        if (false === array_key_exists($name, $this->attributes)) {
            return $default;
        }

        return $this->attributes[$name];
    }

    public function withAttribute(string $name, mixed $value): static
    {
        $new = clone $this;
        $attributes = $this->attributes;
        $attributes[$name] = $value;
        $new->attributes = $attributes;

        return $new;
    }
}
