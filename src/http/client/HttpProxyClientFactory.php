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

namespace kuiper\http\client;

use GuzzleHttp\ClientInterface;
use kuiper\rpc\client\ProxyGenerator;
use kuiper\rpc\client\RpcClient;
use kuiper\rpc\client\RpcExecutorFactory;
use kuiper\rpc\client\RpcResponseFactoryInterface;
use kuiper\rpc\client\RpcResponseNormalizer;
use kuiper\rpc\factory\RpcMethodFactory;
use kuiper\rpc\transporter\GuzzleHttpTransporter;
use kuiper\serializer\NormalizerInterface;

class HttpProxyClientFactory
{
    private ?RpcResponseFactoryInterface $rpcResponseFactory = null;

    public function __construct(
        private readonly ClientInterface $httpClient,
        private readonly NormalizerInterface $normalizer,
    ) {
    }

    /**
     * @return RpcResponseFactoryInterface|null
     */
    public function getRpcResponseFactory(): ?RpcResponseFactoryInterface
    {
        if (null === $this->rpcResponseFactory) {
            $this->rpcResponseFactory = new HttpJsonResponseFactory($this->getRpcResponseNormalizer());
        }

        return $this->rpcResponseFactory;
    }

    public function getRpcResponseNormalizer(): RpcResponseNormalizer
    {
        return new RpcResponseNormalizer($this->normalizer, $this->getReflectionDocBlockFactory());
    }

    /**
     * @param RpcResponseFactoryInterface|null $rpcResponseFactory
     */
    public function setRpcResponseFactory(?RpcResponseFactoryInterface $rpcResponseFactory): void
    {
        $this->rpcResponseFactory = $rpcResponseFactory;
    }

    /**
     * @template T
     *
     * @param class-string<T> $interfaceClass
     *
     * @return T
     *
     * @throws \ReflectionException
     */
    public function create(string $interfaceClass)
    {
        $proxyGenerator = new ProxyGenerator();
        $generatedClass = $proxyGenerator->generate($interfaceClass);
        $generatedClass->eval();
        $class = $generatedClass->getClassName();

        $rpcClient = new RpcClient(new GuzzleHttpTransporter($this->httpClient), $this->getRpcResponseFactory());
        $requestFactory = new HttpRpcRequestFactory($this->normalizer, new RpcMethodFactory());
        $rpcExecutorFactory = new RpcExecutorFactory($requestFactory, $rpcClient);

        return new $class($rpcExecutorFactory);
    }
}
