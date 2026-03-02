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

namespace kuiper\serializer\adapter;

use CuyZ\Valinor\Mapper\MappingError;
use CuyZ\Valinor\Mapper\TreeMapper;
use CuyZ\Valinor\MapperBuilder;
use kuiper\reflection\ReflectionTypeInterface;
use kuiper\serializer\exception\SerializeException;
use kuiper\serializer\NormalizerInterface;
use kuiper\serializer\SerializerInterface;

/**
 * Valinor 序列化器适配器.
 *
 * 将 Valinor 库适配到 Kuiper 序列化器接口
 */
class ValinorSerializerAdapter implements SerializerInterface
{
    private readonly TreeMapper $mapper;

    /**
     * @param array<string, NormalizerInterface> $normalizers
     */
    public function __construct(
        ?MapperBuilder $builder = null,
        private readonly array $normalizers = [],
    ) {
        $builder = $builder ?? new MapperBuilder();

        // 注册 Kuiper 的 normalizers 作为 Valinor converters
        foreach ($this->normalizers as $className => $normalizer) {
            if ($normalizer instanceof NormalizerInterface) {
                $builder->registerConverter(
                    fn ($value, callable $next) => is_a($value, $className)
                        ? $normalizer->normalize($value)
                        : $next($value)
                );
            }
        }

        $this->mapper = $builder->mapper();
    }

    public function toJson(mixed $data, int $options = 0): string
    {
        try {
            if (is_object($data) || is_array($data)) {
                $normalized = $this->normalize($data);

                return json_encode($normalized, $options | JSON_THROW_ON_ERROR);
            }

            return json_encode($data, $options | JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new SerializeException('Failed to encode JSON', 0, $e);
        }
    }

    public function fromJson(string $jsonString, string|object $type): mixed
    {
        try {
            $data = json_decode($jsonString, true, 512, JSON_THROW_ON_ERROR);

            return $this->denormalize($data, $type);
        } catch (\JsonException $e) {
            throw new SerializeException('Failed to decode JSON', 0, $e);
        }
    }

    public function normalize(mixed $object): mixed
    {
        if (is_array($object)) {
            return array_map(fn ($item) => $this->normalize($item), $object);
        }

        if (is_object($object)) {
            try {
                return $this->mapper->map('array', $object);
            } catch (MappingError $e) {
                throw new SerializeException('Failed to normalize object', 0, $e);
            }
        }

        return $object;
    }

    public function denormalize(mixed $data, string|ReflectionTypeInterface $className): mixed
    {
        try {
            $signature = $className instanceof ReflectionTypeInterface
                ? $this->typeToSignature($className)
                : $className;

            return $this->mapper->map($signature, $data);
        } catch (MappingError $e) {
            throw new SerializeException('Failed to map to '.$signature.': '.$e->getDescription(), 0, $e);
        }
    }

    private function typeToSignature(ReflectionTypeInterface $type): string
    {
        if ($type->isArray()) {
            $elementType = $type->getValueType();

            return $elementType
                ? 'list<'.$this->typeToSignature($elementType).'>'
                : 'array';
        }

        if ($type->isComposite()) {
            return implode('|', array_map(
                fn ($t) => $this->typeToSignature($t),
                $type->getTypes()
            ));
        }

        return $type->getName();
    }
}
