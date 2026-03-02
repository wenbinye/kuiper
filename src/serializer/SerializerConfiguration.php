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

use DI\Attribute\Inject;

use function DI\get;

use kuiper\cache\ArrayCache;
use kuiper\cache\ChainedCache;
use kuiper\di\attribute\Bean;
use kuiper\di\ContainerBuilderAwareTrait;
use kuiper\di\DefinitionConfiguration;
use kuiper\helper\ConfigAwareInterface;
use kuiper\helper\ConfigAwareTrait;

use function kuiper\helper\env;

use kuiper\reflection\ReflectionDocBlockFactoryInterface;
use kuiper\serializer\adapter\ValinorSerializerAdapter;
use kuiper\serializer\normalizer\DateTimeNormalizer;
use kuiper\serializer\normalizer\ExceptionNormalizer;
use kuiper\serializer\normalizer\PhpEnumNormalizer;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

class SerializerConfiguration implements DefinitionConfiguration, ConfigAwareInterface
{
    use ContainerBuilderAwareTrait;
    use ConfigAwareTrait;

    public function getDefinitions(): array
    {
        $this->config->mergeWhenAbsent([
            'application' => [
                'serializer' => [
                    'type' => env('SERIALIZER_TYPE', 'kuiper'),
                    'compilation' => [
                        'enabled' => 'true' === env('SERIALIZER_COMPILATION_ENABLED', 'false'),
                    ],
                    'secret' => env('SERIALIZER_SECRET'),
                    'metadata_cache' => [
                        'enabled' => 'true' === env('SERIALIZER_METADATA_CACHE_ENABLED', 'false'),
                        'memory_ttl' => (int) env('SERIALIZER_METADATA_CACHE_MEMORY_TTL', '60'),
                        'memory_size' => (int) env('SERIALIZER_METADATA_CACHE_MEMORY_SIZE', '256'),
                        'file_enabled' => 'true' === env('SERIALIZER_METADATA_CACHE_FILE_ENABLED', 'true'),
                        'dir' => env('SERIALIZER_METADATA_CACHE_DIR', sys_get_temp_dir().'/kuiper-serializer-cache'),
                        'file_ttl' => (int) env('SERIALIZER_METADATA_CACHE_FILE_TTL', '3600'),
                        'redis_enabled' => 'true' === env('SERIALIZER_METADATA_CACHE_REDIS_ENABLED', 'false'),
                        'redis_server' => env('SERIALIZER_METADATA_CACHE_REDIS_SERVER', '127.0.0.1'),
                        'redis_port' => (int) env('SERIALIZER_METADATA_CACHE_REDIS_PORT', '6379'),
                        'redis_ttl' => (int) env('SERIALIZER_METADATA_CACHE_REDIS_TTL', '7200'),
                    ],
                    'valinor' => [
                        'cache_enabled' => 'true' === env('VALINOR_CACHE_ENABLED', 'false'),
                        'cache_dir' => env('VALINOR_CACHE_DIR', 'cache/valinor'),
                    ],
                    // 反序列化安全配置
                    'security' => [
                        // 是否启用严格模式（只允许白名单中的类）
                        'strict_mode' => 'true' === env('SERIALIZER_STRICT_MODE', 'false'),
                        // 允许反序列化的类白名单（逗号分隔）
                        'allowed_classes' => env('SERIALIZER_ALLOWED_CLASSES', ''),
                    ],
                ],
            ],
        ]);

        return [
            NormalizerInterface::class => get(SerializerInterface::class),
            JsonSerializerInterface::class => get(SerializerInterface::class),
        ];
    }

    /**
     * 获取序列化器签名密钥.
     *
     * 优先级:
     * 1. SERIALIZER_SECRET 环境变量 (推荐用于生产)
     * 2. APP_SECRET 或 APP_KEY 环境变量
     * 3. 开发环境使用默认密钥
     */
    private function getSecretKey(): string
    {
        // 从配置中获取
        $secret = $this->config->get('application.serializer.secret');

        if (!empty($secret)) {
            return $secret;
        }

        // 回退到应用密钥
        $appSecret = env('APP_SECRET') ?: env('APP_KEY');
        if (false !== $appSecret && '' !== $appSecret) {
            return hash('sha256', 'serializer:'.$appSecret);
        }

        // 开发环境使用默认密钥
        $env = env('APP_ENV') ?: 'dev';
        if ('prod' !== $env) {
            return 'dev-secret-key-'.gethostname();
        }

        // 生产环境必须有密钥
        throw new \InvalidArgumentException("SERIALIZER_SECRET environment variable must be set in production environment.\n".'Generate one using: openssl rand -base64 32');
    }

    #[Bean('serializer.metadata_cache')]
    public function metadataCache(#[Inject('application.serializer.metadata_cache')] ?array $config): ?CacheInterface
    {
        if (!$config || !$config['enabled']) {
            return null;
        }

        $cacheList = [];

        // L1: 内存缓存
        $cacheList[] = new ArrayCache(
            $config['memory_ttl'],
            $config['memory_size']
        );

        // L2: 文件缓存
        if ($config['file_enabled']) {
            $fileDriver = new \kuiper\cache\stash\Driver\FileDriver([
                'dir' => $config['dir'],
                'ttl' => $config['file_ttl'],
            ]);
            $cacheList[] = new \kuiper\cache\SimpleCache(
                new \kuiper\cache\stash\CacheItemPool($fileDriver)
            );
        }

        // L3: Redis 缓存(可选)
        if ($config['redis_enabled']) {
            $redisDriver = new \kuiper\cache\stash\Driver\RedisDriver([
                'server' => $config['redis_server'],
                'port' => $config['redis_port'],
                'ttl' => $config['redis_ttl'],
            ]);
            $cacheList[] = new \kuiper\cache\SimpleCache(
                new \kuiper\cache\stash\CacheItemPool($redisDriver)
            );
        }

        return new ChainedCache($cacheList);
    }

    #[Bean]
    public function classMetadataFactory(
        ReflectionDocBlockFactoryInterface $reflectionDocBlockFactory,
        #[Inject('serializer.metadata_cache')]
        CacheInterface $metadataCache,
        LoggerInterface $logger,
    ): ClassMetadataFactory {
        return new ClassMetadataFactory(
            $reflectionDocBlockFactory,
            $this->getSecretKey(),
            $metadataCache,
            'class_metadata_',
            $logger
        );
    }

    #[Bean]
    public function serializer(ContainerInterface $container, #[Inject('application.serializer.type')] ?string $type): SerializerInterface
    {
        $type ??= 'kuiper';

        return match ($type) {
            'valinor' => $container->get(ValinorSerializerAdapter::class),
            default => $container->get(Serializer::class),
        };
    }

    #[Bean]
    public function valinorSerializer(#[Inject('application.serializer.valinor')] ?array $config, #[Inject('serializer.normalizers')] array $normalizers): ValinorSerializerAdapter
    {
        $builder = new \CuyZ\Valinor\MapperBuilder();

        // 配置缓存
        if ($config && $config['cache_enabled']) {
            $builder->withCache(new \CuyZ\Valinor\Cache\FileSystemCache($config['cache_dir']));
        }

        return new ValinorSerializerAdapter($builder, $normalizers);
    }

    #[Bean]
    public function kuiperSerializer(
        ReflectionDocBlockFactoryInterface $reflectionDocBlockFactory,
        ClassMetadataFactory $classMetadataFactory,
        #[Inject('serializer.normalizers')]
        array $normalizers,
        #[Inject('serializer.metadata_cache')]
        CacheInterface $cache,
        LoggerInterface $logger,
        #[Inject('application.serializer.compilation.enabled')]
        bool $enableCompilation,
        #[Inject('application.serializer.security')]
        ?array $securityConfig,
    ): Serializer {
        // 解析安全配置
        $allowedClasses = [];
        $strictMode = false;

        if ($securityConfig) {
            $strictMode = $securityConfig['strict_mode'] ?? false;

            // 解析白名单
            $allowedClassesStr = $securityConfig['allowed_classes'] ?? '';
            if (!empty($allowedClassesStr)) {
                $allowedClasses = array_map('trim', explode(',', $allowedClassesStr));
                $allowedClasses = array_filter($allowedClasses, fn ($class) => !empty($class));
            }
        }

        return new Serializer(
            $reflectionDocBlockFactory,
            normalizers: $normalizers,
            cache: $cache,
            enableCompilation: $enableCompilation,
            logger: $logger,
            secretKey: $this->getSecretKey(),
            classMetadataFactory: $classMetadataFactory,
            allowedClasses: $allowedClasses,
            strictMode: $strictMode,
        );
    }

    /**
     * @return array<string, NormalizerInterface>
     */
    #[Bean('serializer.normalizers')]
    public function serializerNormalizers(ContainerInterface $container): array
    {
        return [
            \DateTimeInterface::class => $container->get(DateTimeNormalizer::class),
            \Exception::class => $container->get(ExceptionNormalizer::class),
            \UnitEnum::class => $container->get(PhpEnumNormalizer::class),
        ];
    }
}
