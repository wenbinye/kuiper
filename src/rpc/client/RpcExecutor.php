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
use kuiper\reflection\ReflectionType;
use kuiper\reflection\ReflectionTypeInterface;
use kuiper\reflection\type\ArrayType;
use kuiper\reflection\type\CompositeType;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\middleware\MiddlewareSupport;
use kuiper\serializer\Serializer;
use kuiper\serializer\SerializerInterface;

class RpcExecutor implements RpcExecutorInterface
{
    use MiddlewareSupport;

    /**
     * @param array<int, \kuiper\rpc\middleware\MiddlewareInterface> $middlewares
     */
    public function __construct(
        private readonly RequestHandlerInterface $requestHandler,
        private readonly RpcRequestInterface $request,
        array $middlewares = [],
        private readonly ?SerializerInterface $serializer = null,
        private readonly ?ReflectionDocBlockFactoryInterface $reflectionDocBlockFactory = null,
    ) {
        $this->middlewares = $middlewares;
    }

    public function execute(): mixed
    {
        $response = $this->buildMiddlewareStack($this->requestHandler)->handle($this->request);

        $error = $response->getError();
        if (null !== $error) {
            throw $error;
        }

        $result = $response->getResult();

        $value = $result[0] ?? null;

        return $this->denormalizeResult($value);
    }

    private function denormalizeResult(mixed $value): mixed
    {
        $returnType = $this->getReturnType();
        if (null === $returnType) {
            return $value;
        }

        // void / 伪类型 → 返回 null
        if ($returnType->isPseudo() || 'void' === $returnType->getName()) {
            return null;
        }

        // nullable 且值为 null → 返回 null
        if ($returnType->allowsNull() && null === $value) {
            return null;
        }

        // 标量类型 → 直接返回
        if ($returnType->isScalar()) {
            return $value;
        }

        // 数组类型 (Order[], int[]) → 反序列化每个元素
        if ($returnType->isArray()) {
            return $this->denormalizeArray($value, $returnType);
        }

        // 复合类型 (Order|null, Order[]|null) → 逐类型尝试
        if ($returnType instanceof CompositeType) {
            return $this->denormalizeComposite($value, $returnType);
        }

        // 类类型 → Serializer::denormalize
        if ($returnType->isClass()) {
            $serializer = $this->serializer ?? new Serializer();

            return $serializer->denormalize($value, $returnType->getName());
        }

        return $value;
    }

    private function getReturnType(): ?ReflectionTypeInterface
    {
        $method = $this->request->getRpcMethod();
        $target = $method->getTarget();
        $methodName = $method->getMethodName();
        if (!$target || !is_object($target)) {
            return null;
        }

        $refClass = new \ReflectionClass($target);
        if (!$refClass->hasMethod($methodName)) {
            return null;
        }

        if ($this->reflectionDocBlockFactory) {
            return $this->reflectionDocBlockFactory
                ->createMethodDocBlock($refClass->getMethod($methodName))
                ->getReturnType();
        }

        // Fallback: 使用 PHP 原生反射
        $phpReturnType = $refClass->getMethod($methodName)->getReturnType();
        if (null === $phpReturnType) {
            return null;
        }

        return ReflectionType::fromPhpType($phpReturnType);
    }

    /**
     * @return array<mixed>
     */
    private function denormalizeArray(mixed $value, ReflectionTypeInterface $arrayType): array
    {
        if (!is_array($value)) {
            return [];
        }
        // 支持 ArrayType (T[]) — 两者都满足 isArray()
        $elementType = $arrayType instanceof ArrayType
            ? $arrayType->getValueType()
            : ReflectionType::parse('mixed');
        $result = [];
        $serializer = $this->serializer ?? new Serializer();
        foreach ($value as $item) {
            $result[] = $elementType->isClass()
                ? $serializer->denormalize($item, $elementType->getName())
                : $item;
        }

        return $result;
    }

    private function denormalizeComposite(mixed $value, CompositeType $compositeType): mixed
    {
        $serializer = $this->serializer ?? new Serializer();
        foreach ($compositeType->getTypes() as $subType) {
            if ($subType->isNull() && null === $value) {
                return null;
            }
            if ($subType->isArray() && null !== $value) {
                return $this->denormalizeArray($value, $subType);
            }
            if ($subType->isClass() && null !== $value) {
                return $serializer->denormalize($value, $subType->getName());
            }
            if ($subType->isScalar() && null !== $value) {
                return $value;
            }
        }

        return $value;
    }
}
