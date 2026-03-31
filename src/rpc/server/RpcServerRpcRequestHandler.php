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
            $this->validateArguments($reflectionMethod, $arguments);
            $result = $reflectionMethod->invokeArgs($serviceObj, $arguments);

            return $this->responseFactory->createResponse($request, $result);
        } catch (\Throwable $error) {
            return $this->responseFactory->createErrorResponse($request, $error);
        }
    }

    /**
     * Validate RPC arguments against method parameter types to prevent silent coercion.
     * Supports both positional (numeric keys) and named (string keys) argument arrays,
     * matching the behavior of ReflectionMethod::invokeArgs().
     *
     * @param \ReflectionMethod $method
     * @param array             $arguments
     *
     * @throws \TypeError
     */
    private function validateArguments(\ReflectionMethod $method, array $arguments): void
    {
        $params = $method->getParameters();

        // Detect whether arguments use positional (int keys) or named (string keys) mapping
        $keys = array_keys($arguments);
        $usesPositionalKeys = isset($keys[0]) && is_int($keys[0]);

        foreach ($params as $index => $param) {
            // Resolve the argument value: named mapping by param name, or positional by index
            if (!$usesPositionalKeys) {
                $arg = $arguments[$param->getName()] ?? null;
            } else {
                $arg = $arguments[$index] ?? null;
            }

            if (null === $arg) {
                if (!$param->isDefaultValueAvailable()) {
                    throw new \TypeError(sprintf('Missing required parameter $%s for method %s::%s()', $param->getName(), $method->getDeclaringClass()->getName(), $method->getName()));
                }
                continue;
            }

            $type = $param->getType();
            if (null === $type || ($type->allowsNull() && null === $arg)) {
                continue;
            }
            if ($type instanceof \ReflectionNamedType) {
                $typeName = $type->getName();
                $actualType = gettype($arg);
                $expectedType = match ($typeName) {
                    'int' => 'integer',
                    'float' => 'double',
                    'bool' => 'boolean',
                    'string' => 'string',
                    'array' => 'array',
                    'object' => 'object',
                    default => $typeName,
                };
                if ($actualType !== $expectedType && !($arg instanceof $typeName)) {
                    throw new \TypeError(sprintf('Argument $%s passed to %s::%s() must be of type %s, %s given', $param->getName(), $method->getDeclaringClass()->getName(), $method->getName(), $typeName, $actualType));
                }
            }
        }
    }
}
