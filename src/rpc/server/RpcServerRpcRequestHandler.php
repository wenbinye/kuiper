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

use kuiper\rpc\exception\ErrorCode;
use kuiper\rpc\exception\InvalidRequestException;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\middleware\DelegateRequestHandler;
use kuiper\rpc\middleware\MiddlewareInterface;
use kuiper\rpc\middleware\MiddlewareSupport;
use kuiper\rpc\RpcRequestHandlerInterface;

class RpcServerRpcRequestHandler implements RpcRequestHandlerInterface
{
    use MiddlewareSupport;

    /**
     * @param array<string, Service>            $services
     * @param RpcServerResponseFactoryInterface $responseFactory
     * @param MiddlewareInterface[]             $middlewares
     */
    public function __construct(
        private readonly array $services,
        private readonly RpcServerResponseFactoryInterface $responseFactory,
        array $middlewares = [],
    ) {
        $this->middlewares = $middlewares;
    }

    /**
     * {@inheritDoc}
     */
    public function handle(RpcRequestInterface $request): RpcResponseInterface
    {
        return $this->buildMiddlewareStack(new DelegateRequestHandler([$this, 'serve']))
            ->handle($request);
    }

    /**
     * @throws \ReflectionException
     * @throws InvalidRequestException
     */
    public function serve(RpcRequestInterface $request): RpcResponseInterface
    {
        $method = $request->getRpcMethod();
        $args = $method->getArguments();
        $target = $method->getTarget();
        if (!is_object($target)) {
            $target = $this->resolve($request, $method->getServiceLocator()->getName());
        }
        $reflectionMethod = new \ReflectionMethod($target, $method->getMethodName());
        $parameters = [];
        $out = [];
        $outIndex = 0;
        foreach ($reflectionMethod->getParameters() as $i => $parameter) {
            $value = $args[$i] ?? null;

            // 验证参数类型
            if (null !== $value) {
                $value = $this->validateParameterValue($request, $parameter, $value, $i);
            }

            if ($parameter->isPassedByReference()) {
                $out[$outIndex] = $value;
                $parameters[] = &$out[$outIndex];
                ++$outIndex;
            } else {
                $parameters[] = $value;
            }
        }
        $return = call_user_func_array([$target, $method->getMethodName()], $parameters);
        $request = $request->withRpcMethod($method->withResult(array_merge([$return], $out)));

        return $this->responseFactory->createResponse($request);
    }

    /**
     * 验证参数值是否符合类型声明.
     *
     * @throws InvalidRequestException
     */
    private function validateParameterValue(
        RpcRequestInterface $request,
        \ReflectionParameter $parameter,
        mixed $value,
        int $position,
    ): mixed {
        $type = $parameter->getType();

        // 如果没有类型声明，直接返回
        if (null === $type) {
            return $value;
        }

        // 处理联合类型 (PHP 8.0+)
        if ($type instanceof \ReflectionUnionType) {
            return $this->validateUnionType($request, $parameter, $type, $value, $position);
        }

        // 处理交集类型 (PHP 8.1+)
        if ($type instanceof \ReflectionIntersectionType) {
            return $this->validateIntersectionType($request, $parameter, $type, $value, $position);
        }

        // 处理单一类型
        if ($type instanceof \ReflectionNamedType) {
            return $this->validateNamedType($request, $parameter, $type, $value, $position);
        }

        return $value;
    }

    /**
     * 验证联合类型.
     *
     * @throws InvalidRequestException
     */
    private function validateUnionType(
        RpcRequestInterface $request,
        \ReflectionParameter $parameter,
        \ReflectionUnionType $unionType,
        mixed $value,
        int $position,
    ): mixed {
        $types = $unionType->getTypes();

        // 检查值是否匹配任一类型
        foreach ($types as $type) {
            try {
                if ($this->isValidForType($value, $type)) {
                    return $value;
                }
            } catch (InvalidRequestException) {
                // 继续尝试下一个类型
                continue;
            }
        }

        // 如果都不匹配，抛出异常
        $typeNames = array_map(
            static fn (\ReflectionNamedType $t) => $t->getName(),
            $types
        );

        throw new InvalidRequestException($request, sprintf('Parameter %s (position %d) expects one of types %s, %s given', $parameter->getName(), $position, implode('|', $typeNames), get_debug_type($value)), ErrorCode::INVALID_ARGUMENT);
    }

    /**
     * 验证交集类型.
     *
     * @throws InvalidRequestException
     */
    private function validateIntersectionType(
        RpcRequestInterface $request,
        \ReflectionParameter $parameter,
        \ReflectionIntersectionType $intersectionType,
        mixed $value,
        int $position,
    ): mixed {
        $types = $intersectionType->getTypes();

        // 检查值是否匹配所有类型
        foreach ($types as $type) {
            if (!$this->isValidForType($value, $type)) {
                $typeNames = array_map(
                    static fn (\ReflectionNamedType $t) => $t->getName(),
                    $types
                );

                throw new InvalidRequestException($request, sprintf('Parameter %s (position %d) expects all of types %s, %s given', $parameter->getName(), $position, implode('&', $typeNames), get_debug_type($value)), ErrorCode::INVALID_ARGUMENT);
            }
        }

        return $value;
    }

    /**
     * 验证命名类型.
     *
     * @throws InvalidRequestException
     */
    private function validateNamedType(
        RpcRequestInterface $request,
        \ReflectionParameter $parameter,
        \ReflectionNamedType $type,
        mixed $value,
        int $position,
    ): mixed {
        $typeName = $type->getName();

        // 允许 null 如果类型是可空的
        if ($type->allowsNull() && null === $value) {
            return $value;
        }

        // 验证内置类型
        if ($type->isBuiltin()) {
            return $this->validateBuiltinType($request, $parameter, $type, $value, $position);
        }

        // 验证对象类型
        if (!is_object($value) && !$this->canConvertToObject($value, $typeName)) {
            throw new InvalidRequestException($request, sprintf('Parameter %s (position %d) expects %s, %s given', $parameter->getName(), $position, $typeName, get_debug_type($value)), ErrorCode::INVALID_ARGUMENT);
        }

        // 验证对象是否为指定类的实例
        if (is_object($value) && !$value instanceof $typeName) {
            throw new InvalidRequestException($request, sprintf('Parameter %s (position %d) expects instance of %s, %s given', $parameter->getName(), $position, $typeName, get_debug_type($value)), ErrorCode::INVALID_ARGUMENT);
        }

        return $value;
    }

    /**
     * 验证内置类型.
     *
     * @throws InvalidRequestException
     */
    private function validateBuiltinType(
        RpcRequestInterface $request,
        \ReflectionParameter $parameter,
        \ReflectionNamedType $type,
        mixed $value,
        int $position,
    ): mixed {
        $typeName = $type->getName();

        return match ($typeName) {
            'bool' => is_bool($value) ? $value : $this->throwTypeError(
                $request,
                $parameter,
                $position,
                $type,
                $value
            ),
            'int' => is_int($value) ? $value : $this->throwTypeError(
                $request,
                $parameter,
                $position,
                $type,
                $value
            ),
            'float' => is_float($value) || is_int($value) ? (float) $value : $this->throwTypeError(
                $request,
                $parameter,
                $position,
                $type,
                $value
            ),
            'string' => is_string($value) ? $value : $this->throwTypeError(
                $request,
                $parameter,
                $position,
                $type,
                $value
            ),
            'array' => is_array($value) ? $value : $this->throwTypeError(
                $request,
                $parameter,
                $position,
                $type,
                $value
            ),
            'callable' => is_callable($value) ? $value : $this->throwTypeError(
                $request,
                $parameter,
                $position,
                $type,
                $value
            ),
            'mixed', 'null' => $value,
            default => $value,
        };
    }

    /**
     * 检查值是否对给定类型有效.
     */
    private function isValidForType(mixed $value, \ReflectionNamedType $type): bool
    {
        $typeName = $type->getName();

        if ($type->allowsNull() && null === $value) {
            return true;
        }

        return match (true) {
            'bool' === $typeName => is_bool($value),
            'int' === $typeName => is_int($value),
            'float' === $typeName => is_float($value) || is_int($value),
            'string' === $typeName => is_string($value),
            'array' === $typeName => is_array($value),
            'callable' === $typeName => is_callable($value),
            'mixed' === $typeName => true,
            !$type->isBuiltin() => is_object($value) && $value instanceof $typeName,
            default => true,
        };
    }

    /**
     * 检查值是否可以转换为指定对象类型.
     */
    private function canConvertToObject(mixed $value, string $className): bool
    {
        // 可以添加自定义转换逻辑
        // 例如，数组转换为 DTO 对象
        return false;
    }

    /**
     * 抛出类型错误异常.
     *
     * @return never
     *
     * @throws InvalidRequestException
     */
    private function throwTypeError(
        RpcRequestInterface $request,
        \ReflectionParameter $parameter,
        int $position,
        \ReflectionNamedType $type,
        mixed $value,
    ): never {
        $typeName = $type->getName();
        $actualType = get_debug_type($value);

        throw new InvalidRequestException($request, sprintf('Parameter %s (position %d) expects type %s, %s given', $parameter->getName(), $position, $typeName.($type->allowsNull() ? '|null' : ''), $actualType), ErrorCode::INVALID_ARGUMENT);
    }

    /**
     * @throws InvalidRequestException
     */
    private function resolve(RpcRequestInterface $request, string $serviceName): object
    {
        if (!isset($this->services[$serviceName])) {
            throw new InvalidRequestException($request, "Service {$serviceName} not found", ErrorCode::INVALID_ARGUMENT);
        }

        return $this->services[$serviceName]->getService();
    }
}
