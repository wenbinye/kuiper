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

namespace kuiper\helper;

use kuiper\TestCase;

class ConfigTest extends TestCase
{
    public static function configArray()
    {
        return [
            'int' => 1,
            'array' => [1, 2, [3, 4]],
            'map' => [
                'k1' => 'v1',
                'k2' => 'v2',
            ],
            'map2' => [
                'k1' => ['v1'],
            ],
            'array2' => [
                ['k1' => 'v1'],
            ],
        ];
    }
    public static function createConfig(): Config
    {
        return Config::create(self::configArray());
    }

    public function testToArray(): void
    {
        $this->assertEquals($this->configArray(), $this->createConfig()->toArray());
    }

    public function testArrayAccess(): void
    {
        $array = $this->createConfig();
        foreach ([
                     'int' => 1,
                     'array[0]' => 1,
                     'array[1]' => 2,
                     'array[2][0]' => 3,
                     'array[2][1]' => 4,
                     'map.k1' => 'v1',
                     'map.k2' => 'v2',
                     'map2.k1[0]' => 'v1',
                     'array2[0].k1' => 'v1',
                 ] as $key => $val) {
            $this->assertSame($val, $array->get($key), $key.' not equal');
        }
        $this->assertEquals([
            'k1' => 'v1',
            'k2' => 'v2',
        ], $array['map']->toArray());
    }

    public function testName(): void
    {
        $array = $this->createConfig();
        $this->assertEquals('v1', $array->get('array2[0].k1'));
    }

    public function testWhenMergeNotArrayKeyThenReplaceOriginal(): void
    {
        $p = Config::create(['app' => ['foo' => '']]);
        $p->merge(['app' => ['foo' => ['one' => 1]], 'one' => 1]);
        $this->assertEquals($p->toArray(), ['app' => ['foo' => ['one' => 1]], 'one' => 1]);
    }

    public function testWhenMergeArrayKeyThenReplaceOriginal(): void
    {
        $p = Config::create(['app' => ['foo' => '']]);
        $p->merge(['app' => ['foo' => 'one']]);
        $this->assertEquals($p->toArray(), ['app' => ['foo' => 'one']]);
    }

    public function testWhenMergeIndexBasedArrayAndNotArrayThenReplace(): void
    {
        $p = Config::create(['app' => ['foo' => '']]);
        $p->merge(['app' => ['foo' => ['one']]]);
        $this->assertEquals($p->toArray(), ['app' => ['foo' => ['one']]]);
    }

    public function testWhenMergeIndexBasedArrayAndExistThenAppend(): void
    {
        $p = Config::create(['app' => ['foo' => ['one']]]);
        $p->merge(['app' => ['foo' => ['two']]]);
        $this->assertEquals($p->toArray(), ['app' => ['foo' => ['one', 'two']]]);
    }

    public function testWhenMergeIndexBasedArrayAndNoAppendThenReplaceExist(): void
    {
        $p = Config::create(['app' => ['foo' => ['one', 'two']]]);
        $p->replace(['app' => ['foo' => ['three']]]);
        $this->assertEquals($p->toArray(), ['app' => ['foo' => ['three']]]);
    }

    public function testWhenGetKeyIsArrayThenReturnArray(): void
    {
        $p = Config::create(['app' => ['foo' => ['one', 'two']]]);
        $this->assertEquals($p->get('app'), ['foo' => ['one', 'two']]);
    }

    public function testmergeWhenAbsent(): void
    {
        $p = Config::create(['app' => ['foo' => ['one', 'two']]]);
        $p->mergeWhenAbsent([
            'app' => [
                'foo' => 'foo_value',
                'bar' => 'bar_value',
            ], ]);
        $this->assertEquals($p->get('app'), ['foo' => ['one', 'two'], 'bar' => 'bar_value']);
    }

    public function testmergeWhenAbsentExistArray(): void
    {
        $p = Config::create(['app' => ['foo' => ['one', 'two']]]);
        $p->mergeWhenAbsent([
            'app' => [
                'foo' => ['foo_value'],
            ], ]);
        $this->assertEquals($p->get('app'), ['foo' => ['one', 'two']]);
    }

    public function testSetExistKey(): void
    {
        $p = Config::create(['app' => ['foo' => ['one', 'two']]]);
        $p->set('app.foo', 'foo_value');
        $this->assertEquals($p->get('app'), ['foo' => 'foo_value']);
    }

    public function testSetNotExistKey(): void
    {
        $p = Config::create(['app' => ['foo' => ['one', 'two']]]);
        $p->set('app.bar', 'bar_value');
        $this->assertEquals($p->get('app'), ['foo' => ['one', 'two'], 'bar' => 'bar_value']);
    }

    public function testSetNotArrayKey(): void
    {
        $p = Config::create(['app' => ['foo' => ['one', 'two']]]);
        $p->set('app.foo[0].bar', 'bar_value');
        $this->assertEquals($p->get('app'), ['foo' => [['bar' => 'bar_value'], 'two']]);
    }

    public function testMergeIndexBasedArray(): void
    {
        $p = Config::create([
            'middleware' => [
                'a',
            ],
        ]);
        $p->merge([
            'middleware' => [
                'b',
            ],
        ]);
        $this->assertEquals(['a', 'b'], $p->get('middleware'));
    }

    public function testMergeAssocArray(): void
    {
        $properties = Config::create([
            'middleware' => [
                'a',
            ],
        ]);
        $properties->merge([
            'middleware' => [
                -1 => 'c',
                100 => 'b',
            ],
        ]);
        $middleware = $properties->get('middleware');
        // var_export($middleware);
        $this->assertEquals(['a', 'c', 'b'], array_values($middleware));
        ksort($middleware);
        $this->assertEquals(['c', 'a', 'b'], array_values($middleware));
    }

    public function testMergeMixedArray(): void
    {
        $properties = Config::create([
            'middleware' => [
                'a',
            ],
        ]);
        $properties->merge([
            'middleware' => [
                'd',
                -1 => 'c',
                100 => 'b',
                'e',
            ],
        ]);
        $middleware = $properties->get('middleware');
        // var_export($middleware);
        $this->assertEquals([
            0 => 'd',
            -1 => 'c',
            100 => 'b',
            101 => 'e',
        ], $middleware);
        $this->assertEquals(['d', 'c', 'b', 'e'], array_values($middleware));
        ksort($middleware);
        $this->assertEquals(['c', 'd', 'b', 'e'], array_values($middleware));
    }

    public function testMergeToAssocArray(): void
    {
        $properties = Config::create([
            'middleware' => [
                0 => 'd',
                -1 => 'c',
                100 => 'b',
            ],
        ]);
        $properties->merge([
            'middleware' => [
                101 => 'e',
            ],
        ]);
        $middleware = $properties->get('middleware');
        // var_export($middleware);
        $this->assertEquals([
            0 => 'd',
            -1 => 'c',
            100 => 'b',
            101 => 'e',
        ], $middleware);
    }

    public function testReplacePlaceholder(): void
    {
        $properties = Config::create([
            'base_path' => '/path',
            'view_path' => '{base_path}/views',
            'tmpl_path' => '{view_path}/a.html',
            'handler' => [
                [
                    'constructor' => [
                        'stream' => '{base_path}/access.log',
                    ],
                ],
            ],
        ]);
        $properties->replacePlaceholder();
        $this->assertEquals([
            'base_path' => '/path',
            'view_path' => '/path/views',
            'tmpl_path' => '/path/views/a.html',
            'handler' => [
                [
                    'constructor' => [
                        'stream' => '/path/access.log',
                    ],
                ],
            ],
        ], $properties->toArray());
    }

    public function testReplacePlaceholderWithPredicate(): void
    {
        $properties = Config::create([
            'application' => [
                'base_path' => '{ENV.APP_PATH}',
            ],
            'ENV' => [
                'BASE_MODULE' => 'function () { eval }',
                'APP_PATH' => '/path',
            ],
        ]);
        // $properties->replacePlaceholder();
        $properties->replacePlaceholder(function (string $key) {
            return !str_starts_with($key, 'ENV.');
        });
        $this->assertEquals([
            'application' => [
                'base_path' => '/path',
            ],
            'ENV' => [
                'BASE_MODULE' => 'function () { eval }',
                'APP_PATH' => '/path',
            ],
        ], $properties->toArray());
    }

    public function testModifyInplace(): void
    {
        $properties = Config::create([
            'application' => [
                'redis' => [
                    'host' => 'localhost',
                ],
            ],
        ]);
        $properties->application->redis->merge([
            'host' => '127.0.0.1',
        ]);
        $this->assertEquals('127.0.0.1', $properties->get('application.redis.host'));
    }

    public function testWith(): void
    {
        $properties = Config::create([
            'application' => [
                'redis' => [
                    'host' => 'localhost',
                ],
            ],
        ]);
        $properties->with('application.redis', function ($value) {
            $value->merge([
                'host' => '127.0.0.1',
            ]);
        });
        $this->assertEquals('127.0.0.1', $properties->get('application.redis.host'));
    }

    public function testArrayValueAppend(): void
    {
        $properties = Config::create([
            'application' => [
                'web' => [
                    'middleware' => [
                        'foo',
                    ],
                ],
            ],
        ]);
        $properties->with('application.web.middleware', function (Config $value) {
            $value->append('bar');
        });
        $this->assertEquals(['foo', 'bar'], $properties->get('application.web.middleware'));
    }
}
