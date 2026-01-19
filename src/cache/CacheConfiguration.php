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

namespace kuiper\cache;

use DI\Attribute\Inject;
use kuiper\cache\stash\CacheItemPool;
use kuiper\cache\stash\driver\Composite;
use kuiper\cache\stash\driver\Ephemeral;
use kuiper\cache\stash\driver\RedisDriver;
use kuiper\di\attribute\Bean;
use kuiper\di\ContainerBuilderAwareTrait;
use kuiper\di\DefinitionConfiguration;
use kuiper\helper\Arrays;
use kuiper\helper\ConfigAwareInterface;
use kuiper\helper\ConfigAwareTrait;

use function kuiper\helper\env;

use kuiper\helper\Text;
use kuiper\swoole\coroutine\Coroutine;
use kuiper\swoole\pool\ConnectionProxyGenerator;
use kuiper\swoole\pool\PoolFactoryInterface;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Container\ContainerInterface;
use Psr\SimpleCache\CacheInterface;

class CacheConfiguration implements DefinitionConfiguration, ConfigAwareInterface
{
    use ContainerBuilderAwareTrait;
    use ConfigAwareTrait;

    public function getDefinitions(): array
    {
        $this->config->mergeWhenAbsent([
            'application' => [
                'cache' => [
                    'implementation' => env('CACHE_IMPLEMENTATION'),
                    'namespace' => env('CACHE_NAMESPACE'),
                    'lifetime' => (int) env('CACHE_LIFETIME', '0'),
                    'memory' => [
                        'enabled' => 'true' === env('CACHE_MEMORY_ENABLED'),
                        'lifetime' => (int) env('CACHE_MEMORY_LIFETIME', '1'),
                        'max_items' => (int) env('CACHE_MEMORY_MAX_ITEMS', '1000'),
                        'serialize' => 'true' === env('CACHE_MEMORY_SERIALIZE'),
                    ],
                ],
                'redis' => [
                    'host' => env('REDIS_HOST', 'localhost'),
                    'port' => (int) env('REDIS_PORT', '6379'),
                    'password' => env('REDIS_PASSWORD', env('REDIS_PASS')),
                    'database' => (int) env('REDIS_DATABASE', '0'),
                ],
            ],
        ]);

        return [];
    }

    #[Bean]
    public function redis(ContainerInterface $container, #[Inject('application.redis')] ?array $redisConfig): \Redis
    {
        if (!isset($redisConfig)) {
            $redisConfig = [];
        }
        $connect = static function () use ($redisConfig) {
            return RedisFactory::createConnection(RedisFactory::buildDsn($redisConfig), $redisConfig);
        };
        if (Coroutine::isEnabled()) {
            return ConnectionProxyGenerator::create($container->get(PoolFactoryInterface::class), \Redis::class, $connect);
        } else {
            return $connect();
        }
    }

    #[Bean('memoryCache')]
    public function memoryCache(Ephemeral $driver): CacheItemPoolInterface
    {
        return new CacheItemPool($driver);
    }

    #[Bean]
    public function stashEphemeralDriver(#[Inject('application.cache.memory')] ?array $config): Ephemeral
    {
        $config = Arrays::mapKeys($config, static function ($key) {
            return lcfirst(Text::camelCase($key));
        });
        $defaultLifetime = $config['lifetime'] ?? 1;
        if (!isset($config['maxLifetime'])) {
            $config['maxLifetime'] = $defaultLifetime * 2;
        }

        return new Ephemeral($config);
    }

    #[Bean]
    public function kuiperCacheItemPool(ContainerInterface $container): CacheItemPoolInterface
    {
        $options = $container->get('application.cache');
        $redisDriver = new RedisDriver(array_merge([
            'redis' => $container->get(\Redis::class),
            'prefix' => $options['namespace'] ?? '',
        ]));
        if (isset($options['memory']['enabled']) && $options['memory']['enabled']) {
            $drivers = [$container->get(Ephemeral::class), $redisDriver];
        } else {
            $drivers = [$redisDriver];
        }
        $cacheItemPool = new CacheItemPool(new Composite(['drivers' => $drivers]));
        $lifetime = (int) ($cacheConfig['lifetime'] ?? 0);
        if ($lifetime > 0) {
            $cacheItemPool->setDefaultTtl($lifetime);
        }

        return $cacheItemPool;
    }

    #[Bean]
    public function simpleCache(CacheItemPoolInterface $cacheItemPool): CacheInterface
    {
        return new SimpleCache($cacheItemPool);
    }
}
