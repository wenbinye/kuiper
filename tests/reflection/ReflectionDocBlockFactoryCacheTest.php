<?php

declare(strict_types=1);

namespace tests\kuiper\reflection;

use kuiper\reflection\ReflectionDocBlockFactory;
use kuiper\reflection\ReflectionDocBlockFactoryInterface;
use PHPUnit\Framework\TestCase;

class ReflectionDocBlockFactoryCacheTest extends TestCase
{
    private ReflectionDocBlockFactoryInterface $factory;

    protected function setUp(): void
    {
        // 每次测试前重置缓存
        $this->factory = ReflectionDocBlockFactory::createInstance();
        $this->factory->setCacheMaxSize(null);
        $this->factory->clearCache();
    }

    public function testCacheStatsWithLRU(): void
    {
        $this->factory->setCacheMaxSize(100);

        $stats = $this->factory->getCacheStats();

        $this->assertEquals('lru', $stats['mode']);
        $this->assertEquals(100, $stats['max_size']);
    }

    public function testCacheStatsWithInfinite(): void
    {
        $this->factory->setCacheMaxSize(null);

        $stats = $this->factory->getCacheStats();

        $this->assertEquals('infinite', $stats['mode']);
        $this->assertNull($stats['max_size']);
    }

    public function testClearCache(): void
    {
        $this->factory->setCacheMaxSize(100);

        $stats = $this->factory->getCacheStats();
        $this->assertEquals(0, $stats['size']);

        $this->factory->clearCache();

        $stats = $this->factory->getCacheStats();
        $this->assertEquals(0, $stats['size']);
    }

    public function testSetCacheSizeClearsOldCache(): void
    {
        $this->factory->setCacheMaxSize(100);

        $stats1 = $this->factory->getCacheStats();
        $this->assertEquals(100, $stats1['max_size']);

        // 设置新的缓存大小
        $this->factory->setCacheMaxSize(50);

        $stats2 = $this->factory->getCacheStats();
        // 旧缓存应该被清空
        $this->assertEquals(0, $stats2['size']);
        $this->assertEquals(50, $stats2['max_size']);
    }

    public function testCacheModeSwitching(): void
    {
        // 从无限缓存切换到 LRU 缓存
        $this->factory->setCacheMaxSize(null);
        $stats1 = $this->factory->getCacheStats();
        $this->assertEquals('infinite', $stats1['mode']);

        $this->factory->setCacheMaxSize(200);
        $stats2 = $this->factory->getCacheStats();
        $this->assertEquals('lru', $stats2['mode']);
        $this->assertEquals(200, $stats2['max_size']);

        // 切换回无限缓存
        $this->factory->setCacheMaxSize(null);
        $stats3 = $this->factory->getCacheStats();
        $this->assertEquals('infinite', $stats3['mode']);
    }

    protected function tearDown(): void
    {
        // 重置缓存状态
        $this->factory->setCacheMaxSize(null);
        $this->factory->clearCache();
    }
}
