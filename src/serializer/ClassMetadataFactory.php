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

use Exception;
use kuiper\reflection\ReflectionDocBlockFactoryInterface;
use kuiper\reflection\ReflectionTypeInterface;
use kuiper\serializer\attribute\SerializeIgnore;
use kuiper\serializer\attribute\SerializeName;
use kuiper\serializer\exception\ClassNotFoundException;
use kuiper\serializer\exception\NotSerializableException;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use Psr\Log\LoggerInterface;

class ClassMetadataFactory implements LoggerAwareInterface
{
    use LoggerAwareTrait;

    /**
     * @var array<string,ClassMetadata>
     */
    private array $memoryCache = [];

    public function __construct(
        private readonly ReflectionDocBlockFactoryInterface $reflectionDocBlockFactory,
        private readonly string $secretKey = 'default-secret-key', // ✅ 由 Configuration 层负责提供
        private readonly ?CacheItemPoolInterface $cache = null,
        private readonly string $cacheKeyPrefix = 'class_metadata_',
        ?LoggerInterface $logger = null,
    ) {
        $this->logger = $logger;
    }

    /**
     * gets class properties metadata.
     *
     * @throws \ReflectionException
     */
    public function create(string $className): ClassMetadata
    {
        // 1. 检查内存缓存（L1）
        if ($this->isCacheHit($className)) {
            return $this->getCached($className);
        }

        // 2. 检查持久化缓存（L2/L3）
        if ($this->cache) {
            $cacheKey = $this->getCacheKey($className);
            try {
                $item = $this->cache->getItem($cacheKey);
                if ($item->isHit()) {
                    try {
                        $cachedData = $item->get();
                        if (null !== $cachedData && is_array($cachedData)) {
                            $metadata = $this->unserializeMetadata($cachedData);

                            return $this->save($className, $metadata);
                        }
                    } catch (\Exception $e) {
                        $this->logger?->warning('Failed to read cached metadata', [
                            'exception' => $e->getMessage(),
                            'cache_key' => $cacheKey,
                            'class' => $className,
                        ]);
                    }
                }
            } catch (\Exception $e) {
                $this->logger?->warning('Failed to get cache item', [
                    'exception' => $e->getMessage(),
                    'cache_key' => $cacheKey,
                    'class' => $className,
                ]);
            }
        }

        // 3. 创建新元数据
        $metadata = new ClassMetadata($className);
        $class = new \ReflectionClass($className);
        $this->parseConstructor($class, $metadata);
        $this->parseMethods($class, $metadata);
        $this->parseProperties($class, $metadata);

        // 4. 保存到持久化缓存
        if ($this->cache) {
            $cacheKey = $this->getCacheKey($className);
            try {
                $serializedData = $this->serializeMetadata($metadata);
                $signature = $this->generateMetadataSignature($serializedData);
                $item = $this->cache->getItem($cacheKey);
                $item->set([
                    'data' => $serializedData,
                    'signature' => $signature,
                ]);
                $item->expiresAfter(3600);
                $this->cache->save($item);
            } catch (\Exception $e) {
                $this->logger?->warning('Failed to write metadata to cache', [
                    'exception' => $e->getMessage(),
                    'cache_key' => $cacheKey,
                    'class' => $className,
                ]);
            }
        }

        return $this->save($className, $metadata);
    }

    public function clearCache(?string $className = null): void
    {
        if (isset($className)) {
            unset($this->memoryCache[$className]);
            if ($this->cache) {
                $cacheKey = $this->getCacheKey($className);
                $this->cache->deleteItem($cacheKey);
            }
        } else {
            $this->memoryCache = [];
            if ($this->cache) {
                $this->cache->clear();
            }
        }
    }

    private function parseConstructor(\ReflectionClass $class, ClassMetadata $metadata): void
    {
        $reflectionMethod = $class->getConstructor();
        if (null === $reflectionMethod) {
            return;
        }
        $docBlock = $this->reflectionDocBlockFactory->createMethodDocBlock($reflectionMethod);
        $parameterTypes = $docBlock->getParameterTypes();

        foreach ($reflectionMethod->getParameters() as $parameter) {
            $name = $parameter->getName();
            if ($this->isIgnore($parameter)) {
                continue;
            }
            $field = new Field($metadata->getClassName(), $name);
            $field->setType($parameterTypes[$name] ?? null);
            $serializeName = $this->getSerializeName($parameter);
            if (null !== $serializeName) {
                $field->setSerializeName($serializeName);
            }
            if ($parameter->isDefaultValueAvailable()) {
                $field->setDefaultValue($parameter->getDefaultValue());
            }
            $metadata->addConstructorArg($field);
        }
    }

    private function parseMethods(\ReflectionClass $class, ClassMetadata $metadata): void
    {
        $isException = $class->isSubclassOf(\Exception::class);
        foreach ($class->getMethods() as $method) {
            if ($method->isStatic() || !$method->isPublic()) {
                continue;
            }
            // ignore trace and traceAsString for Exception class
            if ($isException && in_array($method->getName(), ['getTrace', 'getTraceAsString'], true)) {
                continue;
            }
            $this->parseSetter($method, $metadata);
            $this->parseGetter($method, $metadata);
        }
    }

    protected function parseSetter(\ReflectionMethod $method, ClassMetadata $metadata): void
    {
        $name = $method->getName();
        if (str_starts_with($name, 'set')
            && 1 === $method->getNumberOfParameters()
            && !$this->isIgnore($method)) {
            $docBlock = $this->reflectionDocBlockFactory->createMethodDocBlock($method);
            $types = array_values($docBlock->getParameterTypes());
            if (!$this->validateType($types[0])) {
                throw new NotSerializableException(sprintf('Cannot serialize class %s for method %s', $method->getDeclaringClass()->getName(), $method->getName()));
            }
            $field = new Field($metadata->getClassName(), lcfirst(substr($name, 3)));
            $field->setType($types[0]);
            $field->setSetter($name);
            $serializeName = $this->getSerializeName($method);
            if (null !== $serializeName) {
                $field->setSerializeName($serializeName);
            }
            $metadata->addSetter($field);
        }
    }

    protected function parseGetter(\ReflectionMethod $method, ClassMetadata $metadata): void
    {
        $name = $method->getName();
        if (preg_match('/^(get|is|has)(.+)/', $name, $matches)
            && 0 === $method->getNumberOfParameters()
            && !$this->isIgnore($method)) {
            $type = $this->reflectionDocBlockFactory->createMethodDocBlock($method)->getReturnType();
            if (!$this->validateType($type)) {
                throw new NotSerializableException(sprintf('Cannot serialize class %s for method %s', $method->getDeclaringClass()->getName(), $method->getName()));
            }
            $field = new Field($metadata->getClassName(), lcfirst($matches[2]));
            $field->setType($type);
            $field->setGetter($name);
            $serializeName = $this->getSerializeName($method);
            if (null !== $serializeName) {
                $field->setSerializeName($serializeName);
            }
            $metadata->addGetter($field);
        }
    }

    private function parseProperties(\ReflectionClass $class, ClassMetadata $metadata): void
    {
        foreach ($class->getProperties() as $property) {
            if ($property->isStatic() || $this->isIgnore($property)) {
                continue;
            }
            $type = $this->reflectionDocBlockFactory->createPropertyDocBlock($property)->getType();
            if (!$this->validateType($type)) {
                throw new NotSerializableException(sprintf('Cannot serialize class %s for property %s', $property->getDeclaringClass()->getName(), $property->getName()));
            }
            $field = new Field($metadata->getClassName(), $property->getName());
            $field->setPublic($property->isPublic());
            $field->setType($type);
            $serializeName = $this->getSerializeName($property);
            if (null !== $serializeName) {
                $field->setSerializeName($serializeName);
            }
            $getter = $metadata->getGetter($property->getName());
            if (null !== $getter) {
                if ($getter->getType()->isUnknown()) {
                    $getter->setType($field->getType());
                }
                $getter->setSerializeName($field->getSerializeName());
            } else {
                $metadata->addGetter($field);
            }
            $setter = $metadata->getSetter($property->getName());
            if (null !== $setter) {
                if ($setter->getType()->isUnknown()) {
                    $setter->setType($field->getType());
                }
                $setter->setSerializeName($field->getSerializeName());
            } elseif (!$property->isReadOnly()) {
                $metadata->addSetter($field);
            }
        }
    }

    protected function isIgnore(\ReflectionMethod|\ReflectionProperty|\ReflectionParameter $reflector): bool
    {
        return count($reflector->getAttributes(SerializeIgnore::class)) > 0;
    }

    protected function getSerializeName(\ReflectionMethod|\ReflectionProperty|\ReflectionParameter $reflector): ?string
    {
        $attributes = $reflector->getAttributes(SerializeName::class);
        if (count($attributes) > 0) {
            /** @var SerializeName $attribute */
            $attribute = $attributes[0]->newInstance();

            return $attribute->getName();
        }

        return null;
    }

    private function isCacheHit(string $className): bool
    {
        return isset($this->memoryCache[$className]);
    }

    private function getCached(string $className): ClassMetadata
    {
        return $this->memoryCache[$className];
    }

    private function save(string $className, ClassMetadata $metadata): ClassMetadata
    {
        return $this->memoryCache[$className] = $metadata;
    }

    private function validateType(ReflectionTypeInterface $type): bool
    {
        return !$type->isResource();
    }

    private function getCacheKey(string $className): string
    {
        return $this->cacheKeyPrefix.str_replace('\\', '_', $className);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeMetadata(ClassMetadata $metadata): array
    {
        return $metadata->__serialize();
    }

    /**
     * @param array<string, mixed> $data
     */
    private function unserializeMetadata(array $data): ClassMetadata
    {
        // 1. 验证数据结构
        if (!isset($data['data']) || !is_array($data['data'])) {
            throw new \InvalidArgumentException('Invalid metadata: missing data');
        }

        if (!isset($data['data']['className']) || !is_string($data['data']['className'])) {
            throw new \InvalidArgumentException('Invalid metadata: missing className');
        }

        $className = $data['data']['className'];

        // 2. 验证类存在
        if (!class_exists($className) && !interface_exists($className)) {
            throw new ClassNotFoundException("Class '{$className}' does not exist");
        }

        // 3. 验证签名
        if (!$this->verifyMetadataSignature($data['data'], $data['signature'] ?? '')) {
            throw new \RuntimeException('Metadata signature verification failed for class: '.$className);
        }

        // 4. 验证字段数据
        foreach (['getters', 'setters', 'constructorArgs'] as $fieldType) {
            if (isset($data['data'][$fieldType]) && is_array($data['data'][$fieldType])) {
                foreach ($data['data'][$fieldType] as $field) {
                    if (!$field instanceof Field) {
                        throw new \InvalidArgumentException('Invalid field type in '.$fieldType);
                    }
                }
            }
        }

        // 5. 创建元数据对象(不使用 __unserialize,因为 className 是 readonly)
        $metadata = new ClassMetadata($className);

        // 手动设置字段
        foreach ($data['data']['getters'] ?? [] as $field) {
            $metadata->addGetter($field);
        }
        foreach ($data['data']['setters'] ?? [] as $field) {
            $metadata->addSetter($field);
        }
        foreach ($data['data']['constructorArgs'] ?? [] as $field) {
            $metadata->addConstructorArg($field);
        }

        return $metadata;
    }

    private function generateMetadataSignature(array $data): string
    {
        return hash_hmac('sha256', json_encode($data), $this->secretKey);
    }

    private function verifyMetadataSignature(array $data, string $signature): bool
    {
        if (!$this->cache) {
            return true;
        }

        $expected = $this->generateMetadataSignature($data);

        return hash_equals($expected, $signature);
    }
}
