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

namespace kuiper\cache\tests;

use kuiper\cache\ArrayCache;
use kuiper\cache\ChainedCache;
use PHPUnit\Framework\TestCase;

class CacheFixesTest extends TestCase
{
    public function testArrayCacheCanStoreNull()
    {
        $cache = new ArrayCache();
        $cache->set('null_key', null);

        // 应该返回 null，而不是 default 值
        $this->assertNull($cache->get('null_key', 'default'));
        $this->assertTrue($cache->has('null_key'));
    }

    public function testArrayCacheCanStoreFalse()
    {
        $cache = new ArrayCache();
        $cache->set('false_key', false);

        // 应该返回 false，而不是 default 值
        $this->assertFalse($cache->get('false_key', 'default'));
        $this->assertTrue($cache->has('false_key'));
    }

    public function testArrayCacheCanStoreZero()
    {
        $cache = new ArrayCache();
        $cache->set('zero_key', 0);

        // 应该返回 0，而不是 default 值
        $this->assertSame(0, $cache->get('zero_key', 'default'));
        $this->assertTrue($cache->has('zero_key'));
    }

    public function testArrayCacheCanStoreEmptyString()
    {
        $cache = new ArrayCache();
        $cache->set('empty_key', '');

        // 应该返回空字符串，而不是 default 值
        $this->assertSame('', $cache->get('empty_key', 'default'));
        $this->assertTrue($cache->has('empty_key'));
    }

    public function testChainedCacheCanStoreNull()
    {
        $cache1 = new ArrayCache();
        $cache2 = new ArrayCache();
        $chainedCache = new ChainedCache([$cache1, $cache2]);

        $chainedCache->set('null_key', null);

        // 应该返回 null，而不是 default 值
        $this->assertNull($chainedCache->get('null_key', 'default'));
        $this->assertTrue($chainedCache->has('null_key'));
    }

    public function testChainedCacheCanStoreFalse()
    {
        $cache1 = new ArrayCache();
        $cache2 = new ArrayCache();
        $chainedCache = new ChainedCache([$cache1, $cache2]);

        $chainedCache->set('false_key', false);

        // 应该返回 false，而不是 default 值
        $this->assertFalse($chainedCache->get('false_key', 'default'));
        $this->assertTrue($chainedCache->has('false_key'));
    }

    public function testChainedCacheCanStoreZero()
    {
        $cache1 = new ArrayCache();
        $cache2 = new ArrayCache();
        $chainedCache = new ChainedCache([$cache1, $cache2]);

        $chainedCache->set('zero_key', 0);

        // 应该返回 0，而不是 default 值
        $this->assertSame(0, $chainedCache->get('zero_key', 'default'));
        $this->assertTrue($chainedCache->has('zero_key'));
    }

    public function testChainedCacheReadFromFirstCache()
    {
        $cache1 = new ArrayCache();
        $cache2 = new ArrayCache();

        // 只在第一个缓存中设置值
        $cache1->set('key', 'value1');

        $chainedCache = new ChainedCache([$cache1, $cache2]);

        // 应该从第一个缓存读取
        $this->assertSame('value1', $chainedCache->get('key'));
    }

    public function testChainedCacheReadFromSecondCache()
    {
        $cache1 = new ArrayCache();
        $cache2 = new ArrayCache();

        // 只在第二个缓存中设置值
        $cache2->set('key', 'value2');

        $chainedCache = new ChainedCache([$cache1, $cache2]);

        // 应该从第二个缓存读取
        $this->assertSame('value2', $chainedCache->get('key'));
    }
}
