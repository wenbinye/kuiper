<?php

declare(strict_types=1);

namespace kuiper\tests\serializer;

use kuiper\cache\ArrayCache;
use kuiper\reflection\ReflectionDocBlockFactoryInterface;
use kuiper\serializer\ClassMetadata;
use kuiper\serializer\ClassMetadataFactory;
use PHPUnit\Framework\TestCase;

class ClassMetadataFactoryCacheTest extends TestCase
{
    private ReflectionDocBlockFactoryInterface $reflectionDocBlockFactory;

    protected function setUp(): void
    {
        $this->reflectionDocBlockFactory = \kuiper\reflection\ReflectionDocBlockFactory::getInstance();
    }

    public function testCacheWithArrayCache()
    {
        $cache = new ArrayCache(60, 256);
        $factory = new ClassMetadataFactory($this->reflectionDocBlockFactory, 'test-secret-key', $cache);

        // 第一次创建 - 应该解析类
        $metadata1 = $factory->create(TestClass::class);
        $this->assertInstanceOf(ClassMetadata::class, $metadata1);
        $this->assertCount(2, $metadata1->getGetters());

        // 第二次获取 - 应该从内存缓存获取
        $metadata2 = $factory->create(TestClass::class);
        $this->assertSame($metadata1, $metadata2);

        // 清除内存缓存
        $factory->clearCache();

        // 第三次获取 - 应该从 ArrayCache 获取
        $metadata3 = $factory->create(TestClass::class);
        $this->assertEquals($metadata1, $metadata3);
        $this->assertNotSame($metadata1, $metadata3);
    }

    public function testCacheSavesClassMetadata()
    {
        $cache = new ArrayCache(60, 256);
        $factory = new ClassMetadataFactory($this->reflectionDocBlockFactory, 'test-secret-key', $cache);

        // 创建元数据
        $metadata = $factory->create(TestClass::class);

        // 直接从缓存读取
        $cacheKey = 'class_metadata_'.str_replace('\\', '_', TestClass::class);
        $cachedData = $cache->get($cacheKey);

        $this->assertIsArray($cachedData);
        // 新格式: 包含 'data' 和 'signature'
        $this->assertArrayHasKey('data', $cachedData);
        $this->assertArrayHasKey('signature', $cachedData);
        $this->assertArrayHasKey('className', $cachedData['data']);
        $this->assertArrayHasKey('getters', $cachedData['data']);
        $this->assertArrayHasKey('setters', $cachedData['data']);
        $this->assertArrayHasKey('constructorArgs', $cachedData['data']);
        $this->assertSame(TestClass::class, $cachedData['data']['className']);

        // 清除内存缓存以强制从持久化缓存读取
        $factory->clearCache();

        // 验证可以从持久化缓存恢复
        $metadata2 = $factory->create(TestClass::class);
        $this->assertEquals($metadata->getClassName(), $metadata2->getClassName());
    }

    public function testCacheWithoutCache()
    {
        $factory = new ClassMetadataFactory($this->reflectionDocBlockFactory, 'test-secret-key', null);

        $metadata1 = $factory->create(TestClass::class);
        $metadata2 = $factory->create(TestClass::class);

        // 应该从内存缓存获取，同一个实例
        $this->assertSame($metadata1, $metadata2);
    }

    public function testClearSpecificClassCache()
    {
        $cache = new ArrayCache(60, 256);
        $factory = new ClassMetadataFactory($this->reflectionDocBlockFactory, 'test-secret-key', $cache);

        $metadata1 = $factory->create(TestClass::class);
        $factory->clearCache(TestClass::class);

        $metadata2 = $factory->create(TestClass::class);

        // 不应该是同一个实例，因为缓存被清除了
        $this->assertNotSame($metadata1, $metadata2);
    }

    public function testClearAllCache()
    {
        $cache = new ArrayCache(60, 256);
        $factory = new ClassMetadataFactory($this->reflectionDocBlockFactory, 'test-secret-key', $cache);

        $metadata1 = $factory->create(TestClass::class);
        $factory->clearCache();

        $metadata2 = $factory->create(TestClass::class);

        // 不应该是同一个实例
        $this->assertNotSame($metadata1, $metadata2);
    }
}

class TestClass
{
    private string $name;

    private int $age;

    public function __construct(string $name, int $age)
    {
        $this->name = $name;
        $this->age = $age;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getAge(): int
    {
        return $this->age;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function setAge(int $age): void
    {
        $this->age = $age;
    }
}
