<?php

declare(strict_types=1);

namespace tests\kuiper\reflection\resolution;

use kuiper\reflection\resolution\UseStatementCache;
use kuiper\reflection\resolution\UseStatementMap;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;

class UseStatementCacheTest extends TestCase
{
    private string $tempFile;
    private UseStatementCache $cache;

    protected function setUp(): void
    {
        $this->tempFile = sys_get_temp_dir().'/test_use_'.uniqid().'.php';
        file_put_contents($this->tempFile, <<<'PHP'
<?php
namespace App\Models;

use DateTime;
use PHPUnit\Framework\TestCase;
use function strlen;
use const PHP_VERSION;
PHP
);
        $this->cache = new UseStatementCache();
    }

    protected function tearDown(): void
    {
        if (file_exists($this->tempFile)) {
            unlink($this->tempFile);
        }
        $this->cache->clearMemoryCache();
    }

    public function testGetUseStatementsWithoutCache(): void
    {
        $map = $this->cache->getUseStatements($this->tempFile);

        $this->assertInstanceOf(UseStatementMap::class, $map);
        $this->assertEquals('App\Models', $map->getNamespace());
        $this->assertEquals(['DateTime' => 'DateTime', 'TestCase' => 'PHPUnit\Framework\TestCase'], $map->getClassAliases());
    }

    public function testGetUseStatementsUsesMemoryCache(): void
    {
        $map1 = $this->cache->getUseStatements($this->tempFile);
        $map2 = $this->cache->getUseStatements($this->tempFile);

        // Should return the same instance from memory cache
        $this->assertSame($map1, $map2);
    }

    public function testClearMemoryCache(): void
    {
        $map1 = $this->cache->getUseStatements($this->tempFile);
        $this->cache->clearMemoryCache();
        $map2 = $this->cache->getUseStatements($this->tempFile);

        // Should return different instances after clearing
        $this->assertNotSame($map1, $map2);
    }

    public function testGetUseStatementsWithPersistentCache(): void
    {
        $persistentCache = new SimpleCacheItemPool();
        $map = $this->cache->getUseStatements($this->tempFile, $persistentCache);

        $this->assertInstanceOf(UseStatementMap::class, $map);
        $this->assertEquals('App\Models', $map->getNamespace());

        // Verify cache has data
        $this->assertTrue($persistentCache->hasData());
    }

    public function testGetUseStatementsFromPersistentCache(): void
    {
        $persistentCache = new SimpleCacheItemPool();

        // First call - should parse file
        $map1 = $this->cache->getUseStatements($this->tempFile, $persistentCache);
        $classes1 = $map1->getClassAliases();

        // Clear memory cache
        $this->cache->clearMemoryCache();

        // Second call - should use persistent cache
        $map2 = $this->cache->getUseStatements($this->tempFile, $persistentCache);
        $classes2 = $map2->getClassAliases();

        $this->assertEquals($classes1, $classes2);
    }

    public function testPersistentCacheInvalidatedOnFileChange(): void
    {
        $persistentCache = new SimpleCacheItemPool();

        // First call
        $this->cache->getUseStatements($this->tempFile, $persistentCache);
        $this->cache->clearMemoryCache();

        // Modify file - delete and recreate to ensure mtime increases
        sleep(1);
        unlink($this->tempFile);
        file_put_contents($this->tempFile, '<?php namespace App; use ArrayObject;');

        // Second call should reparse (file changed)
        $map = $this->cache->getUseStatements($this->tempFile, $persistentCache);
        $this->assertEquals('App', $map->getNamespace());
    }

    public function testPersistentCacheInvalidatedOnFileDeletion(): void
    {
        $persistentCache = new SimpleCacheItemPool();

        // First call
        $this->cache->getUseStatements($this->tempFile, $persistentCache);
        $this->cache->clearMemoryCache();

        // Delete file
        unlink($this->tempFile);

        // Second call should return empty map (file doesn't exist)
        $map = $this->cache->getUseStatements($this->tempFile, $persistentCache);
        $this->assertInstanceOf(UseStatementMap::class, $map);
    }

    public function testGetUseStatementsWithNonExistentFile(): void
    {
        $nonExistentFile = sys_get_temp_dir().'/non_existent_'.uniqid().'.php';
        $map = $this->cache->getUseStatements($nonExistentFile);

        $this->assertInstanceOf(UseStatementMap::class, $map);
        $this->assertEquals('', $map->getNamespace());
        $this->assertEquals([], $map->getClassAliases());
    }
}

/**
 * Simple cache implementation for testing.
 */
class SimpleCacheItemPool implements CacheItemPoolInterface
{
    private array $storage = [];
    private bool $hasData = false;

    public function getItem(string $key): CacheItemInterface
    {
        return new SimpleCacheItem($key, $this->storage[$key] ?? null, isset($this->storage[$key]));
    }

    public function getItems(array $keys = []): iterable
    {
        return [];
    }

    public function hasItem(string $key): bool
    {
        return isset($this->storage[$key]);
    }

    public function clear(): bool
    {
        $this->storage = [];
        $this->hasData = false;

        return true;
    }

    public function deleteItem(string $key): bool
    {
        unset($this->storage[$key]);

        return true;
    }

    public function deleteItems(array $keys): bool
    {
        foreach ($keys as $key) {
            unset($this->storage[$key]);
        }

        return true;
    }

    public function save(CacheItemInterface $item): bool
    {
        $this->storage[$item->getKey()] = $item->get();
        $this->hasData = true;

        return true;
    }

    public function saveDeferred(CacheItemInterface $item): bool
    {
        return $this->save($item);
    }

    public function commit(): bool
    {
        return true;
    }

    public function hasData(): bool
    {
        return $this->hasData;
    }
}

class SimpleCacheItem implements CacheItemInterface
{
    private string $key;
    private mixed $value;
    private bool $isHit;

    public function __construct(string $key, mixed $value, bool $isHit)
    {
        $this->key = $key;
        $this->value = $value;
        $this->isHit = $isHit;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function get(): mixed
    {
        return $this->value;
    }

    public function isHit(): bool
    {
        return $this->isHit;
    }

    public function set(mixed $value): static
    {
        $this->value = $value;

        return $this;
    }

    public function expiresAt(?\DateTimeInterface $expiration): static
    {
        return $this;
    }

    public function expiresAfter(int|\DateInterval|null $time): static
    {
        return $this;
    }
}
