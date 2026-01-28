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

namespace kuiper\serializer\config;

use kuiper\cache\ArrayCache;
use kuiper\cache\ChainedCache;
use kuiper\di\attribute\Bean;
use kuiper\di\attribute\Configuration;
use kuiper\reflection\ReflectionDocBlockFactoryInterface;
use kuiper\serializer\adapter\ValinorSerializerAdapter;
use kuiper\serializer\ClassMetadataFactory;
use kuiper\serializer\Serializer;
use kuiper\serializer\SerializerInterface;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

#[Configuration]
class SerializerConfiguration
{
    /**
     * 获取序列化器签名密钥.
     *
     * 优先级:
     * 1. KUIPER_SERIALIZER_SECRET 环境变量 (推荐用于生产)
     * 2. APP_SECRET 或 APP_KEY 环境变量
     * 3. 开发环境使用默认密钥
     */
    private function getSecretKey(): string
    {
        // 1. 优先使用专用环境变量
        $secret = getenv('KUIPER_SERIALIZER_SECRET');
        if (false !== $secret && '' !== $secret) {
            return $secret;
        }

        // 2. 回退到应用密钥
        $appSecret = getenv('APP_SECRET') ?: getenv('APP_KEY');
        if (false !== $appSecret && '' !== $appSecret) {
            return hash('sha256', 'serializer:'.$appSecret);
        }

        // 3. 开发环境使用默认密钥
        $env = getenv('APP_ENV') ?: 'dev';
        if ('prod' !== $env) {
            return 'dev-secret-key-'.gethostname();
        }

        // 4. 生产环境必须有密钥
        throw new \InvalidArgumentException("KUIPER_SERIALIZER_SECRET environment variable must be set in production environment.\n".'Generate one using: openssl rand -base64 32');
    }

    #[Bean(name: 'serializer.metadata_cache')]
    public function metadataCache(): ?CacheInterface
    {
        $enabled = $_ENV['SERIALIZER_METADATA_CACHE_ENABLED'] ?? 'false';
        if ('true' !== $enabled) {
            return null;
        }

        $cacheList = [];

        // L1: 内存缓存
        $cacheList[] = new ArrayCache(
            (int) ($_ENV['SERIALIZER_METADATA_CACHE_MEMORY_TTL'] ?? '60'),
            (int) ($_ENV['SERIALIZER_METADATA_CACHE_MEMORY_SIZE'] ?? '256')
        );

        // L2: 文件缓存
        if ('true' === ($_ENV['SERIALIZER_METADATA_CACHE_FILE_ENABLED'] ?? 'true')) {
            $fileDriver = new \kuiper\cache\stash\Driver\FileDriver([
                'dir' => $_ENV['SERIALIZER_METADATA_CACHE_DIR'] ?? sys_get_temp_dir().'/kuiper-serializer-cache',
                'ttl' => (int) ($_ENV['SERIALIZER_METADATA_CACHE_FILE_TTL'] ?? '3600'),
            ]);
            $cacheList[] = new \kuiper\cache\SimpleCache(
                new \kuiper\cache\stash\CacheItemPool($fileDriver)
            );
        }

        // L3: Redis 缓存（可选）
        if ('true' === ($_ENV['SERIALIZER_METADATA_CACHE_REDIS_ENABLED'] ?? 'false')) {
            $redisDriver = new \kuiper\cache\stash\Driver\RedisDriver([
                'server' => $_ENV['SERIALIZER_METADATA_CACHE_REDIS_SERVER'] ?? '127.0.0.1',
                'port' => (int) ($_ENV['SERIALIZER_METADATA_CACHE_REDIS_PORT'] ?? '6379'),
                'ttl' => (int) ($_ENV['SERIALIZER_METADATA_CACHE_REDIS_TTL'] ?? '7200'),
            ]);
            $cacheList[] = new \kuiper\cache\SimpleCache(
                new \kuiper\cache\stash\CacheItemPool($redisDriver)
            );
        }

        return new ChainedCache($cacheList);
    }

    #[Bean(name: ClassMetadataFactory::class)]
    public function classMetadataFactory(
        ReflectionDocBlockFactoryInterface $reflectionDocBlockFactory,
        ?CacheInterface $metadataCache = null,
        ?LoggerInterface $logger = null,
    ): ClassMetadataFactory {
        return new ClassMetadataFactory(
            $reflectionDocBlockFactory,
            $metadataCache,
            'class_metadata_',
            $logger,
            $this->getSecretKey() // ✅ 在配置层设置密钥
        );
    }

    #[Bean(name: 'serializer')]
    public function serializer(): SerializerInterface
    {
        $type = $_ENV['SERIALIZER_TYPE'] ?? 'kuiper';

        return match ($type) {
            'valinor' => $this->valinorSerializer(),
            default => $this->kuiperSerializer(),
        };
    }

    #[Bean(name: 'kuiper.serializer')]
    public function kuiperSerializer(
        ClassMetadataFactory $classMetadataFactory,
        ?CacheInterface $cache = null,
        ?LoggerInterface $logger = null,
    ): Serializer {
        $enableCompilation = ($_ENV['SERIALIZER_COMPILATION_ENABLED'] ?? 'false') === 'true';

        return new Serializer(
            null, // reflectionDocBlockFactory (会使用注入的 classMetadataFactory)
            $this->getNormalizers(),
            $cache,
            $enableCompilation,
            $logger,
            $this->getSecretKey(), // ✅ 传递密钥
            $classMetadataFactory // ✅ 注入 ClassMetadataFactory
        );
    }

    #[Bean(name: 'valinor.serializer')]
    public function valinorSerializer(): ValinorSerializerAdapter
    {
        $builder = new \CuyZ\Valinor\MapperBuilder();

        // 配置缓存
        if (($_ENV['VALINOR_CACHE_ENABLED'] ?? 'false') === 'true') {
            $cacheDir = $_ENV['VALINOR_CACHE_DIR'] ?? 'cache/valinor';
            $builder->withCache(new \CuyZ\Valinor\Cache\FileSystemCache($cacheDir));
        }

        return new ValinorSerializerAdapter($builder, $this->getNormalizers());
    }

    /**
     * @return array<string, \kuiper\serializer\NormalizerInterface>
     */
    private function getNormalizers(): array
    {
        return [
            \DateTimeInterface::class => new \kuiper\serializer\normalizer\DateTimeNormalizer(),
            \UnitEnum::class => new \kuiper\serializer\normalizer\PhpEnumNormalizer(),
            \Exception::class => new \kuiper\serializer\normalizer\ExceptionNormalizer(),
        ];
    }
}
