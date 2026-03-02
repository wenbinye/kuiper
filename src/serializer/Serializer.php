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

namespace kuiper\serializer;

use kuiper\reflection\ReflectionDocBlockFactory;
use kuiper\reflection\ReflectionDocBlockFactoryInterface;
use kuiper\reflection\ReflectionType;
use kuiper\reflection\ReflectionTypeInterface;
use kuiper\reflection\type\ArrayType;
use kuiper\reflection\type\CompositeType;
use kuiper\reflection\type\MapType;
use kuiper\serializer\compiler\CompiledTypeValidator;
use kuiper\serializer\compiler\TypeValidationCodeGenerator;
use kuiper\serializer\exception\MalformedJsonException;
use kuiper\serializer\exception\SerializeException;
use kuiper\serializer\exception\TypeException;
use kuiper\serializer\exception\UnexpectedValueException;
use kuiper\serializer\normalizer\ObjectNormalizer;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

class Serializer implements SerializerInterface, LoggerAwareInterface
{
    use LoggerAwareTrait;

    private const MAX_RECURSION_DEPTH = 256;
    private const MAX_JSON_SIZE = 10485760; // 10MB

    /**
     * @var ObjectNormalizer
     */
    private readonly ObjectNormalizer $objectNormalizer;

    /**
     * @var NormalizerInterface[]
     */
    private array $normalizers = [];

    private readonly ?CompiledTypeValidator $typeValidator;

    /**
     * 反序列化类白名单.
     *
     * @var array<string, bool>
     */
    private array $allowedClasses = [];

    /**
     * 是否启用严格模式（只允许白名单中的类）.
     */
    private bool $strictMode = false;

    public function __construct(
        ?ReflectionDocBlockFactoryInterface $reflectionDocBlockFactory = null,
        array $normalizers = [],
        ?CacheInterface $cache = null,
        bool $enableCompilation = false,
        ?LoggerInterface $logger = null,
        ?string $secretKey = null, // ✅ 可选,用于直接创建时使用
        ?ClassMetadataFactory $classMetadataFactory = null, // ✅ 支持外部注入
        array $allowedClasses = [], // ✅ 反序列化白名单
        bool $strictMode = false, // ✅ 是否启用严格模式
    ) {
        $this->logger = $logger;
        $this->allowedClasses = array_fill_keys($allowedClasses, true);
        $this->strictMode = $strictMode;

        // 优先使用注入的 ClassMetadataFactory,否则创建新的
        if (null === $classMetadataFactory) {
            $actualSecretKey = $secretKey ?? 'default-secret-key';
            $classMetadataFactory = new ClassMetadataFactory(
                $reflectionDocBlockFactory ?? ReflectionDocBlockFactory::getInstance(),
                secretKey: $actualSecretKey,
                cache: $cache,
                logger: $logger,
            );
        }

        $this->objectNormalizer = new ObjectNormalizer($classMetadataFactory, $this);
        foreach ($normalizers as $className => $normalizer) {
            $this->addObjectNormalizer($className, $normalizer);
        }

        if ($enableCompilation) {
            $actualSecretKey = $secretKey ?? 'default-secret-key';
            $this->typeValidator = new CompiledTypeValidator(
                new TypeValidationCodeGenerator(),
                secretKey: $actualSecretKey,
                cache: $cache,
                logger: $logger,
            );
        } else {
            $this->typeValidator = null;
        }
    }

    /**
     * {@inheritdoc}
     */
    public function toJson($data, int $options = 0): string
    {
        return json_encode($this->normalize($data), $options);
    }

    /**
     * {@inheritdoc}
     */
    public function fromJson(string $jsonString, string|object $type): mixed
    {
        // 输入验证
        if (empty($jsonString)) {
            throw new \InvalidArgumentException('JSON string cannot be empty');
        }

        if (strlen($jsonString) > self::MAX_JSON_SIZE) {
            throw new \InvalidArgumentException('JSON string exceeds maximum size of '.self::MAX_JSON_SIZE.' bytes');
        }

        return $this->denormalize(self::decodeJson($jsonString), $type);
    }

    /**
     * {@inheritdoc}
     */
    public function normalize(mixed $object): mixed
    {
        return $this->normalizeWithDepth($object, 0);
    }

    /**
     * @param int<0, max> $depth
     */
    private function normalizeWithDepth(mixed $object, int $depth): mixed
    {
        if ($depth > self::MAX_RECURSION_DEPTH) {
            throw new SerializeException('Maximum recursion depth ('.self::MAX_RECURSION_DEPTH.') exceeded');
        }

        if (is_array($object)) {
            $ret = [];
            foreach ($object as $key => $val) {
                $ret[$key] = $this->normalizeWithDepth($val, $depth + 1);
            }

            return $ret;
        }

        if (is_object($object)) {
            return $this->normalizeObjectWithDepth($object, $depth + 1);
        }

        return $object;
    }

    /**
     * {@inheritdoc}
     */
    public function denormalize(mixed $data, string|ReflectionTypeInterface $className): mixed
    {
        if ($className instanceof ReflectionTypeInterface) {
            return $this->toType($data, $className);
        }

        return $this->toType($data, ReflectionType::parse($className));
    }

    /**
     * Converts value to the type.
     */
    private function toType(mixed $value, ReflectionTypeInterface $type): mixed
    {
        if (!isset($value)) {
            if (!$type->allowsNull()) {
                throw new TypeException('Type '.$type->getName().' does not allow null value');
            }

            return null;
        }

        // 使用编译后的验证器进行类型检查
        if ($this->typeValidator && !$this->typeValidator->validate($type, $value)) {
            throw new TypeException('Value does not match type '.$type->getName());
        }

        if ($type->isClass()) {
            $className = $type->getName();
            if (!class_exists($className) && !interface_exists($className)) {
                throw new SerializeException("Class '$className' does not exist");
            }

            return $this->denormalizeObject($value, $className);
        }

        /** @var CompositeType|ArrayType $type */
        if ($type->isComposite()) {
            foreach ($type->getTypes() as $subtype) {
                if (($subtype->isArray() && is_array($value)) || $subtype->isValid($value)) {
                    return $this->toType($value, $subtype);
                }
            }
            throw new UnexpectedValueException("Expects '$type', got ".ReflectionType::describe($value));
        }

        if ($type->isArray()) {
            if (!is_array($value)) {
                throw new UnexpectedValueException('Expects array, got '.ReflectionType::describe($value));
            }
            if ($type instanceof ArrayType) {
                return $this->toArrayType($value, $type->getValueType(), $type->getDimension());
            }
            if ($type instanceof MapType) {
                $result = [];
                foreach ($value as $key => $item) {
                    $result[$key] = $this->toType($item, $type->getValueType());
                }

                return $result;
            }
        }

        if ($type->isScalar()) {
            return $type->sanitize($value);
        }

        throw new UnexpectedValueException("Expects '$type', got ".ReflectionType::describe($value));
    }

    private function toArrayType(array $value, ReflectionTypeInterface $valueType, int $dimension): array
    {
        $result = [];
        if (1 === $dimension) {
            foreach ($value as $item) {
                $result[] = $this->toType($item, $valueType);
            }
        } else {
            foreach ($value as $item) {
                $result[] = $this->toArrayType($item, $valueType, $dimension - 1);
            }
        }

        return $result;
    }

    private function normalizeObject(object $object): mixed
    {
        return $this->normalizeObjectWithDepth($object, 0);
    }

    /**
     * @param int<0, max> $depth
     */
    private function normalizeObjectWithDepth(object $object, int $depth): mixed
    {
        if ($depth > self::MAX_RECURSION_DEPTH) {
            throw new SerializeException('Maximum recursion depth ('.self::MAX_RECURSION_DEPTH.') exceeded');
        }

        if ($object instanceof \JsonSerializable) {
            return $object->jsonSerialize();
        }
        foreach ($this->normalizers as $className => $normalizer) {
            if ($object instanceof $className) {
                return $normalizer->normalize($object);
            }
        }

        return $this->objectNormalizer->normalize($object, $depth);
    }

    private function denormalizeObject(mixed $data, string $className): mixed
    {
        // 检查反序列化白名单
        $this->checkClassAllowed($className);

        foreach ($this->normalizers as $typeClass => $normalizer) {
            if (is_a($className, $typeClass, true)) {
                return $normalizer->denormalize($data, $className);
            }
        }

        return $this->objectNormalizer->denormalize($data, $className);
    }

    /**
     * 检查类是否允许反序列化.
     *
     * @throws SerializeException
     */
    private function checkClassAllowed(string $className): void
    {
        // 如果启用了严格模式，只允许白名单中的类
        if ($this->strictMode) {
            if (!isset($this->allowedClasses[$className])) {
                throw new SerializeException("Class '{$className}' is not in the deserialization whitelist. ".'Add it to the allowed classes list or disable strict mode.');
            }

            return;
        }

        // 在非严格模式下，检查黑名单（已知的危险类）
        if ($this->isDangerousClass($className)) {
            throw new SerializeException("Class '{$className}' is blacklisted and cannot be deserialized due to security reasons.");
        }
    }

    /**
     * 检查是否为已知危险类.
     */
    private function isDangerousClass(string $className): bool
    {
        // 已知的危险类黑名单（可根据需要扩展）
        $dangerousClasses = [
            // PHP 原生危险类
            'ReflectionClass',
            'ReflectionFunction',
            'ReflectionMethod',
            'ReflectionProperty',
            'SoapClient',
            'SimpleXMLElement',
            'DOMDocument',
            'SplObjectStorage',
            // 常见危险模式类
            'GuzzleHttp\Cookie\FileCookieJar', // 可能导致任意文件写入
            'Monolog\Handler\RotatingFileHandler', // 可能导致任意文件写入
            'Swift_KeyCache_DiskKeyCache', // 可能导致任意文件写入
        ];

        foreach ($dangerousClasses as $dangerousClass) {
            if ($className === $dangerousClass || is_a($className, $dangerousClass, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @throws \JsonException
     */
    public static function decodeJson(string $json): mixed
    {
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (false === $data) {
            throw new MalformedJsonException(sprintf("%s, json string was '%s'", json_last_error_msg(), $json));
        }

        return $data;
    }

    public static function getMaxJsonSize(): int
    {
        return self::MAX_JSON_SIZE;
    }

    public static function getMaxRecursionDepth(): int
    {
        return self::MAX_RECURSION_DEPTH;
    }

    public function addObjectNormalizer(string $className, NormalizerInterface $normalizer): void
    {
        $this->normalizers[$className] = $normalizer;
    }

    /**
     * 添加允许反序列化的类到白名单.
     *
     * @param string[] $classNames 类名数组
     */
    public function addAllowedClasses(array $classNames): void
    {
        foreach ($classNames as $className) {
            $this->allowedClasses[$className] = true;
        }
    }

    /**
     * 从白名单中移除类.
     *
     * @param string[] $classNames 类名数组
     */
    public function removeAllowedClasses(array $classNames): void
    {
        foreach ($classNames as $className) {
            unset($this->allowedClasses[$className]);
        }
    }

    /**
     * 获取当前的白名单.
     *
     * @return string[]
     */
    public function getAllowedClasses(): array
    {
        return array_keys($this->allowedClasses);
    }

    /**
     * 设置是否启用严格模式.
     *
     * 在严格模式下，只有白名单中的类才能被反序列化。
     */
    public function setStrictMode(bool $strictMode): void
    {
        $this->strictMode = $strictMode;
    }

    /**
     * 检查是否启用了严格模式.
     */
    public function isStrictMode(): bool
    {
        return $this->strictMode;
    }
}
