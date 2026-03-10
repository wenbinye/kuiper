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

namespace kuiper\rpc\servicediscovery;

use kuiper\rpc\servicediscovery\ServiceEndpoint;
use kuiper\rpc\servicediscovery\SwooleTableServiceEndpointCache;
use PHPUnit\Framework\TestCase;

/**
 * @requires extension swoole
 */
class SwooleTableServiceEndpointCacheTest extends TestCase
{
    private SwooleTableServiceEndpointCache $cache;

    protected function setUp(): void
    {
        parent::setUp();

        if (!extension_loaded('swoole')) {
            $this->markTestSkipped('Swoole extension is not loaded');
        }

        $this->cache = new SwooleTableServiceEndpointCache();
    }

    public function testConstructor(): void
    {
        $cache = new SwooleTableServiceEndpointCache();

        $this->assertInstanceOf(SwooleTableServiceEndpointCache::class, $cache);
    }

    public function testConstructorWithCustomTtl(): void
    {
        $cache = new SwooleTableServiceEndpointCache(120);

        $this->assertInstanceOf(SwooleTableServiceEndpointCache::class, $cache);
    }

    public function testConstructorWithCustomCapacity(): void
    {
        $cache = new SwooleTableServiceEndpointCache(60, 512);

        $this->assertInstanceOf(SwooleTableServiceEndpointCache::class, $cache);
    }

    public function testConstructorWithCustomSize(): void
    {
        $cache = new SwooleTableServiceEndpointCache(60, 256, 4096);

        $this->assertInstanceOf(SwooleTableServiceEndpointCache::class, $cache);
    }

    public function testExtendsSwooleTableCache(): void
    {
        $this->assertInstanceOf(\kuiper\cache\SwooleTableCache::class, $this->cache);
    }

    public function testSetAndGet(): void
    {
        $endpoint = ServiceEndpoint::fromString('testService@tcp://localhost:8080');
        $this->cache->set('service1', $endpoint);
        $result = $this->cache->get('service1');
        $this->assertInstanceOf(ServiceEndpoint::class, $result);
        $this->assertEquals('localhost', $result->current()->getHost());
        $this->assertEquals(8080, $result->current()->getPort());
    }

    public function testGetReturnsNullForNonExistentKey(): void
    {
        $result = $this->cache->get('nonexistent');

        $this->assertNull($result);
    }

    public function testDelete(): void
    {
        $endpoint = ServiceEndpoint::fromString('testService@tcp://127.0.0.1:9000');
        $this->cache->set('service1', $endpoint);
        $this->assertNotNull($this->cache->get('service1'));

        $this->cache->delete('service1');
        $this->assertNull($this->cache->get('service1'));
    }

    public function testClear(): void
    {
        $endpoint1 = ServiceEndpoint::fromString('testService@tcp://localhost:8080');
        $endpoint2 = ServiceEndpoint::fromString('testService@tcp://localhost:8081');
        $this->cache->set('service1', $endpoint1);
        $this->cache->set('service2', $endpoint2);

        $this->cache->clear();

        $this->assertNull($this->cache->get('service1'));
        $this->assertNull($this->cache->get('service2'));
    }

    public function testHas(): void
    {
        $endpoint = ServiceEndpoint::fromString('testService@tcp://localhost:8080');

        $this->assertFalse($this->cache->has('service1'));

        $this->cache->set('service1', $endpoint);

        $this->assertTrue($this->cache->has('service1'));
    }

    public function testGetMultiple(): void
    {
        $endpoint1 = ServiceEndpoint::fromString('testService@tcp://localhost:8080');
        $endpoint2 = ServiceEndpoint::fromString('testService@tcp://localhost:8081');
        $this->cache->set('service1', $endpoint1);
        $this->cache->set('service2', $endpoint2);

        $results = $this->cache->getMultiple(['service1', 'service2', 'nonexistent']);

        $this->assertIsArray($results);
        $this->assertArrayHasKey('service1', $results);
        $this->assertArrayHasKey('service2', $results);
        $this->assertArrayHasKey('nonexistent', $results);
        $this->assertInstanceOf(ServiceEndpoint::class, $results['service1']);
        $this->assertInstanceOf(ServiceEndpoint::class, $results['service2']);
        $this->assertNull($results['nonexistent']);
    }

    public function testSetMultiple(): void
    {
        $endpoints = [
            'service1' => ServiceEndpoint::fromString('testService@tcp://localhost:8080'),
            'service2' => ServiceEndpoint::fromString('testService@tcp://localhost:8081'),
        ];

        $this->cache->setMultiple($endpoints);

        $this->assertTrue($this->cache->has('service1'));
        $this->assertTrue($this->cache->has('service2'));
    }

    public function testDeleteMultiple(): void
    {
        $endpoint1 = ServiceEndpoint::fromString('testService@tcp://localhost:8080');
        $endpoint2 = ServiceEndpoint::fromString('testService@tcp://localhost:8081');
        $this->cache->set('service1', $endpoint1);
        $this->cache->set('service2', $endpoint2);

        $this->cache->deleteMultiple(['service1', 'service2']);

        $this->assertFalse($this->cache->has('service1'));
        $this->assertFalse($this->cache->has('service2'));
    }

    public function testSerializeServiceEndpoint(): void
    {
        $endpoint = ServiceEndpoint::fromString('testService@tcp://192.168.1.1:9999');

        // Use reflection to test protected serialize method
        $reflection = new \ReflectionClass($this->cache);
        $method = $reflection->getMethod('serialize');
        $method->setAccessible(true);

        $serialized = $method->invoke($this->cache, $endpoint);

        $this->assertIsString($serialized);
        $this->assertStringContainsString('192.168.1.1', $serialized);
        $this->assertStringContainsString('9999', $serialized);
    }

    public function testUnserializeServiceEndpoint(): void
    {
        $endpointString = 'testService@tcp://192.168.1.1:9999';

        // Use reflection to test protected unserialize method
        $reflection = new \ReflectionClass($this->cache);
        $method = $reflection->getMethod('unserialize');
        $method->setAccessible(true);

        $unserialized = $method->invoke($this->cache, $endpointString);

        $this->assertInstanceOf(ServiceEndpoint::class, $unserialized);
        $this->assertEquals('192.168.1.1', $unserialized->current()->getHost());
        $this->assertEquals(9999, $unserialized->current()->getPort());
    }

    public function testRoundTripSerialization(): void
    {
        $original = ServiceEndpoint::fromString('testService@tcp://example.com:8080');

        $this->cache->set('test', $original);
        $retrieved = $this->cache->get('test');

        $this->assertEquals($original->current()->getHost(), $retrieved->current()->getHost());
        $this->assertEquals($original->current()->getPort(), $retrieved->current()->getPort());
    }

    public function testWithDifferentServiceEndpoints(): void
    {
        $endpoints = [
            'tcp' => ServiceEndpoint::fromString('testService@tcp://localhost:8080'),
            'tcp2' => ServiceEndpoint::fromString('testService@tcp://127.0.0.1:9000'),
            'tcp3' => ServiceEndpoint::fromString('testService@tcp://192.168.1.100:80'),
        ];

        foreach ($endpoints as $key => $endpoint) {
            $this->cache->set($key, $endpoint);
        }

        foreach ($endpoints as $key => $original) {
            $retrieved = $this->cache->get($key);
            $this->assertEquals($original->current()->getHost(), $retrieved->current()->getHost());
            $this->assertEquals($original->current()->getPort(), $retrieved->current()->getPort());
        }
    }

    public function testKeyDataConstant(): void
    {
        $reflection = new \ReflectionClass(SwooleTableServiceEndpointCache::class);

        $this->assertTrue($reflection->hasConstant('KEY_DATA'));
        $this->assertEquals('data', $reflection->getConstant('KEY_DATA'));
    }

    public function testKeyExpiresConstant(): void
    {
        $reflection = new \ReflectionClass(SwooleTableServiceEndpointCache::class);

        $this->assertTrue($reflection->hasConstant('KEY_EXPIRES'));
        $this->assertEquals('expires', $reflection->getConstant('KEY_EXPIRES'));
    }

    public function testDefaultTtl(): void
    {
        // The cache should have a default TTL
        // We can't easily test the actual TTL without waiting, but we can verify it works
        $endpoint = ServiceEndpoint::fromString('testService@tcp://localhost:8080');

        $this->cache->set('test', $endpoint);

        // Immediately after set, should exist
        $this->assertNotNull($this->cache->get('test'));
    }

    public function testCacheCapacity(): void
    {
        // Test with small capacity
        $cache = new SwooleTableServiceEndpointCache(60, 10, 2048);

        for ($i = 0; $i < 10; $i++) {
            $port = 8000 + $i;
            $endpoint = ServiceEndpoint::fromString("service{$i}@tcp://localhost:{$port}");
            $cache->set("service{$i}", $endpoint);
        }

        // All should be retrievable
        for ($i = 0; $i < 10; $i++) {
            $this->assertNotNull($cache->get("service{$i}"));
        }
    }

    public function testImplementsPsr16Cache(): void
    {
        $this->assertInstanceOf(\Psr\SimpleCache\CacheInterface::class, $this->cache);
    }
}
