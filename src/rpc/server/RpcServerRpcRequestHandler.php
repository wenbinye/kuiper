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

namespace kuiper\rpc\server;

use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\middleware\DelegateRequestHandler;
use kuiper\rpc\middleware\MiddlewareSupport;

class RpcServerRpcRequestHandler implements ServerRequestHandlerInterface
{
    use MiddlewareSupport;

    public function __construct(
        private readonly ServiceRegistryInterface $registry,
        private readonly RpcServerResponseFactoryInterface $responseFactory,
    ) {
    }

    public function handle(RpcRequestInterface $request): RpcResponseInterface
    {
        $handler = new DelegateRequestHandler(fn ($req) => $this->serve($req));

        return $this->buildMiddlewareStack($handler)->handle($request);
    }

    public function serve(RpcRequestInterface $request): RpcResponseInterface
    {
        $rpcMethod = $request->getRpcMethod();
        $methodName = $rpcMethod->getMethodName();
        $arguments = $rpcMethod->getArguments();
        $serviceLocator = $rpcMethod->getServiceLocator();

        $service = $this->registry->getService($serviceLocator);
        if (null === $service) {
            $error = new \RuntimeException(
                'Service not found: '.$serviceLocator->getName()
            );

            return $this->responseFactory->createErrorResponse($request, $error);
        }

        $serviceObj = $service instanceof Service ? $service->getService() : $service;

        try {
            $reflectionMethod = new \ReflectionMethod($serviceObj, $methodName);
            $result = $reflectionMethod->invokeArgs($serviceObj, $arguments);

            return $this->responseFactory->createResponse($request, $result);
        } catch (\Throwable $error) {
            return $this->responseFactory->createErrorResponse($request, $error);
        }
    }
}
