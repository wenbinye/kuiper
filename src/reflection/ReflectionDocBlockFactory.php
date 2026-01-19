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

namespace kuiper\reflection;

use kuiper\helper\Text;
use kuiper\reflection\cache\LRUCache;
use kuiper\reflection\exception\ClassNotFoundException;
use kuiper\reflection\resolution\FqcnResolver;
use kuiper\reflection\resolution\UseStatementCache;
use kuiper\reflection\type\ArrayType;
use kuiper\reflection\type\ClassType;
use kuiper\reflection\type\CompositeType;
use kuiper\reflection\type\MapType;

class ReflectionDocBlockFactory implements ReflectionDocBlockFactoryInterface
{
    private const METHOD_PARAM_REGEX = '/@param\s+([^\n]+?)\s+\$([a-zA-Z_\x7f-\xff][a-zA-Z\d_\x7f-\xff]*)/';

    /**
     * @var ReflectionDocBlockFactoryInterface|null
     */
    private static ?ReflectionDocBlockFactoryInterface $instance = null;

    /**
     * @var LRUCache|null
     */
    private ?LRUCache $lruCache = null;

    /**
     * @var array
     */
    private array $infiniteCache = [];

    /**
     * @var UseStatementCache|null
     */
    private ?UseStatementCache $useStatementCache = null;

    private function __construct(
        ?int $cacheMaxSize = null,
        ?UseStatementCache $useStatementCache = null,
    ) {
        if (null !== $cacheMaxSize) {
            $this->lruCache = new LRUCache($cacheMaxSize);
        }
        $this->useStatementCache = $useStatementCache;
    }

    public static function createInstance(
        int $cacheMaxSize = 1000,
        ?UseStatementCache $useStatementCache = null,
    ): ReflectionDocBlockFactoryInterface {
        return new self($cacheMaxSize, $useStatementCache ?? new UseStatementCache());
    }

    /**
     * Sets cache size limit.
     *
     * @param int $maxSize Maximum cache entries, null means unlimited
     */
    public function setCacheMaxSize(?int $maxSize): void
    {
        if (null !== $maxSize) {
            $this->lruCache = new LRUCache($maxSize);
            $this->infiniteCache = [];
        } else {
            $this->lruCache = null;
        }
    }

    /**
     * Clears all cache.
     */
    public function clearCache(): void
    {
        if (null !== $this->lruCache) {
            $this->lruCache->clear();
        }
        $this->infiniteCache = [];
    }

    /**
     * Gets cache statistics.
     *
     * @return array{size: int, max_size: int|null, mode: string}
     */
    public function getCacheStats(): array
    {
        if (null !== $this->lruCache) {
            return [
                'mode' => 'lru',
                'size' => $this->lruCache->getSize(),
                'max_size' => $this->lruCache->getMaxSize(),
            ];
        }

        return [
            'mode' => 'infinite',
            'size' => count($this->infiniteCache, COUNT_RECURSIVE),
            'max_size' => null,
        ];
    }

    public static function getInstance(): ReflectionDocBlockFactoryInterface
    {
        return self::$instance ??= self::createInstance();
    }

    public function createPropertyDocBlock(\ReflectionProperty $property): ReflectionPropertyDocBlockInterface
    {
        return $this->getCached($property, function () use ($property): ReflectionPropertyDocBlock {
            $type = ReflectionType::fromPhpType($property->getType());
            if ($type->isUnknown()) {
                $type = $this->parseTypeFromDocBlock(
                    (string) $property->getDocComment(),
                    $this->getPropertyDeclaringClass($property),
                    'var'
                ) ?? $type;
            }

            return new ReflectionPropertyDocBlock($property, $type);
        }, 'property:');
    }

    public function createMethodDocBlock(\ReflectionMethod $method): ReflectionMethodDocBlockInterface
    {
        return $this->getCached($method, function () use ($method): ReflectionMethodDocBlock {
            return new ReflectionMethodDocBlock($method, $this->getParameterTypes($method), $this->getReturnType($method));
        }, 'method:');
    }

    /**
     * @param \ReflectionMethod $method
     *
     * @return array<string, ReflectionTypeInterface>
     */
    private function getParameterTypes(\ReflectionMethod $method): array
    {
        /** @var ReflectionTypeInterface[] $parameterTypes */
        $parameterTypes = [];
        foreach ($method->getParameters() as $parameter) {
            $parameterTypes[$parameter->getName()] = ReflectionType::fromPhpType($parameter->getType());
        }
        [$docBlock, $declaringClass] = $this->getMethodDocComment($method);
        if ('' !== $docBlock && preg_match_all(self::METHOD_PARAM_REGEX, $docBlock, $matches)) {
            foreach ($matches[2] as $index => $name) {
                if (!isset($parameterTypes[$name])) {
                    continue;
                }
                if ($parameterTypes[$name]->isUnknown()) {
                    // if type is unknown, parse from doc block param tag
                    $docType = $this->parseType($matches[1][$index], $declaringClass);
                    if (null !== $docType) {
                        $parameterTypes[$name] = $docType;
                    }
                }
            }
        }

        return $parameterTypes;
    }

    private function getReturnType(\ReflectionMethod $method): ReflectionTypeInterface
    {
        $type = ReflectionType::fromPhpType($method->getReturnType());
        if (!$type->isUnknown()) {
            return $type;
        }
        [$docBlock, $declaringClass] = $this->getMethodDocComment($method);
        if ('' !== $docBlock && preg_match(self::getDocTagRegexp('return'), $docBlock)) {
            return $this->parseTypeFromDocBlock($docBlock, $declaringClass, 'return') ?? $type;
        }

        return $type;
    }

    private function getCached(\ReflectionMethod|\ReflectionProperty $reflection, callable $callback, string $prefix): mixed
    {
        $className = $reflection->getDeclaringClass()->getName();
        $key = $prefix.$reflection->getName();
        $cacheKey = $className.':'.$key;

        // Use LRU cache
        if (null !== $this->lruCache) {
            $value = $this->lruCache->get($cacheKey);
            if (null === $value) {
                $value = $callback();
                $this->lruCache->set($cacheKey, $value);
            }

            return $value;
        }

        // Use infinite cache (backward compatibility)
        if (!isset($this->infiniteCache[$className][$key])) {
            $this->infiniteCache[$className][$key] = $callback();
        }

        return $this->infiniteCache[$className][$key];
    }

    private function parseTypeFromDocBlock(string $docBlock, \ReflectionClass $declaringClass, string $annotationTag): ?ReflectionTypeInterface
    {
        if ('' !== $docBlock && preg_match(self::getDocTagRegexp($annotationTag), $docBlock, $matches)) {
            return $this->parseType($matches[1], $declaringClass);
        }

        return null;
    }

    private static function getDocTagRegexp(string $annotationTag): string
    {
        if ('param' === $annotationTag) {
            return '/@param\s+(.*?)\s*\$/ms';
        }

        return '#@'.$annotationTag.'\s+(.*?)\s*$#ms';
    }

    /**
     * Parses the type.
     */
    private function parseType(string $type, \ReflectionClass $declaringClass): ?ReflectionTypeInterface
    {
        if (empty($type)) {
            throw new \InvalidArgumentException('Type cannot be empty');
        }
        if (in_array($type, ['self', 'static', '$this'], true)) {
            return ReflectionType::parse($declaringClass->getName());
        }
        $reflectionType = ReflectionType::parse($type);
        try {
            return $this->resolveFqcn($reflectionType, $declaringClass);
        } catch (\ReflectionException $e) {
            trigger_error('Parse type error: '.$e->getMessage());

            return null;
        }
    }

    /**
     * @throws exception\SyntaxErrorException
     * @throws ClassNotFoundException
     * @throws exception\FileNotFoundException
     */
    private function resolveFqcn(ReflectionTypeInterface $type, \ReflectionClass $declaringClass): ReflectionTypeInterface
    {
        /** @var ArrayType|CompositeType $type */
        if ($type->isArray()) {
            $valueType = $this->resolveFqcn($type->getValueType(), $declaringClass);
            if ($type instanceof ArrayType) {
                return new ArrayType($valueType, $type->getDimension(), $type->allowsNull());
            }
            if ($type instanceof MapType) {
                return new MapType($type->getKeyType(), $valueType, $type->allowsNull());
            }
        }

        if ($type->isComposite()) {
            $types = [];
            foreach ($type->getTypes() as $subType) {
                $types[] = $this->resolveFqcn($subType, $declaringClass);
            }

            return CompositeType::create($types);
        }

        if ($type->isClass()) {
            $name = $type->getName();
            if ('\\' !== $name[0] && $declaringClass->getFileName()) {
                $fqcn = $this->createFqcnResolver($declaringClass->getFileName())
                    ->resolve($name, $declaringClass->getNamespaceName());
                $this->assertClassExists($fqcn);

                return new ClassType($fqcn, $type->allowsNull());
            }

            $this->assertClassExists($name);
        }

        return $type;
    }

    private function getMethodDocComment(\ReflectionMethod $method): array
    {
        $doc = (string) $method->getDocComment();
        if (Text::isEmpty($doc) || false !== stripos($doc, '@inheritdoc')) {
            $name = $method->getName();
            $class = $method->getDeclaringClass();
            if ((false !== ($parent = $class->getParentClass())) && $parent->hasMethod($name)) {
                return $this->getMethodDocComment($parent->getMethod($name));
            }
            foreach ($class->getInterfaces() as $interface) {
                if ($interface->hasMethod($name)) {
                    $method = $interface->getMethod($name);

                    return [(string) $method->getDocComment(), $method->getDeclaringClass()];
                }
            }
        }

        return [$doc, $method->getDeclaringClass()];
    }

    private function createFqcnResolver(string $fileName): FqcnResolver
    {
        $cache = $this->useStatementCache ?? new UseStatementCache();
        $useStatementMap = $cache->getUseStatements($fileName);

        return new FqcnResolver($useStatementMap);
    }

    /**
     * @throws ClassNotFoundException
     */
    private function assertClassExists(string $className): void
    {
        if (class_exists($className) || interface_exists($className)) {
            return;
        }
        throw new ClassNotFoundException("Class '$className' does not exist");
    }

    protected function getPropertyDeclaringClass(\ReflectionProperty $property): \ReflectionClass
    {
        foreach ($property->getDeclaringClass()->getTraits() as $trait) {
            if ($trait->hasProperty($property->getName())) {
                return $trait;
            }
        }

        return $property->getDeclaringClass();
    }
}
