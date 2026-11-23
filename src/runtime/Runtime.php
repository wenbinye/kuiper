<?php

declare(strict_types=1);

namespace kuiper\runtime;

use Composer\Autoload\ClassLoader;
use kuiper\cache\stash\CacheItemPool;
use kuiper\cache\stash\driver\Ephemeral;
use kuiper\cache\stash\driver\FileDriver;
use kuiper\di\ContainerBuilder;
use kuiper\helper\ComposerJson;
use kuiper\helper\Config;

use function kuiper\helper\env;

use kuiper\logger\LoggerConfiguration;
use Nyholm\Psr7Server\ServerRequestCreator;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Runtime\GenericRuntime;
use Symfony\Component\Runtime\RunnerInterface;
use Symfony\Component\Runtime\SymfonyRuntime;

/**
 * A runtime for Kuiper applications.
 *
 * Supports console applications, PSR-15 HTTP handlers (php-fpm / php -S)
 * and FrankenPHP worker mode.
 *
 * @author Tobias Nyholm <tobias.nyholm@gmail.com>
 */
class Runtime extends SymfonyRuntime
{
    private ?ContainerInterface $container = null;

    public function __construct(array $options = [])
    {
        parent::__construct($options);
    }

    public function getContainer(): ContainerInterface
    {
        if (null === $this->container) {
            $this->container = $this->createContainer();
        }

        return $this->container;
    }

    public function getRunner(?object $application): RunnerInterface
    {
        if ($application instanceof RequestHandlerInterface) {
            $requestCreator = $this->createServerRequestCreator();
            if ((bool) ($_SERVER['FRANKENPHP_WORKER'] ?? $_ENV['FRANKENPHP_WORKER'] ?? false)) {
                return new FrankenPhpWorkerRunner(
                    $application,
                    $requestCreator,
                    (int) ($_SERVER['FRANKENPHP_LOOP_MAX'] ?? $_ENV['FRANKENPHP_LOOP_MAX'] ?? 500)
                );
            }

            return new Psr15Runner($application, $requestCreator);
        }

        return parent::getRunner($application);
    }

    private function createServerRequestCreator(): ServerRequestCreator
    {
        $container = $this->getContainer();

        return new ServerRequestCreator(
            $container->get(ServerRequestFactoryInterface::class),
            $container->get(UriFactoryInterface::class),
            $container->get(UploadedFileFactoryInterface::class),
            $container->get(StreamFactoryInterface::class)
        );
    }

    protected function getArgument(\ReflectionParameter $parameter, ?string $type): mixed
    {
        return match ($type) {
            ContainerInterface::class => $this->getContainer(),
            default => parent::getArgument($parameter, $type),
        };
    }

    protected static function register(GenericRuntime $runtime): GenericRuntime
    {
        $runtime = parent::register($runtime);
        $runtime->options['runtimes'][ContainerInterface::class] = $runtime;

        return $runtime;
    }

    private function getBasePath(): string
    {
        return $this->options['project_dir'];
    }

    private function createContainer(): ContainerInterface
    {
        $config = $this->loadConfig();
        $classLoader = require $this->getBasePath().'/vendor/autoload.php';
        $composerJson = ComposerJson::read($this->getBasePath().'/composer.json');
        $containerConfigFile = $composerJson->getString('extra.kuiper.config-file', $config->getString('application.container_config'));

        // Pre-create a logger for component scan debugging
        $logger = $this->createComponentScanLogger($config, $classLoader);

        $builder = new ContainerBuilder($classLoader, $config);

        // Configure default component scan cache and logger based on environment variable
        $this->configureComponentScanCache($builder);
        if (null !== $logger) {
            $builder->setComponentScanLogger($logger);
        }

        if (file_exists($containerConfigFile)) {
            $containerConfig = require $containerConfigFile;
            if (!empty($containerConfig['configuration'])) {
                foreach ($containerConfig['configuration'] as $configurationBean) {
                    if (is_string($configurationBean)) {
                        $configurationBean = new $configurationBean();
                    }
                    $builder->addConfiguration($configurationBean);
                }
            }
            if (!empty($containerConfig['component_scan'])) {
                $builder->componentScan($containerConfig['component_scan']);
            }
        }

        $container = $builder->build();
        $config->replacePlaceholder(static function (string $key) {
            return !str_starts_with($key, 'ENV.');
        });

        return $container;
    }

    /**
     * Create a logger for component scan debugging.
     *
     * This creates a temporary container with just LoggerConfiguration
     * to get a LoggerInterface instance for component scan logging.
     *
     * @param Config      $config      The application config
     * @param ClassLoader $classLoader The Composer class loader
     *
     * @return LoggerInterface|null The logger instance, or null if creation fails
     */
    private function createComponentScanLogger(Config $config, ClassLoader $classLoader): ?LoggerInterface
    {
        try {
            $loggerBuilder = new ContainerBuilder($classLoader, $config);
            $loggerBuilder->addConfiguration(new LoggerConfiguration());
            $tempContainer = $loggerBuilder->build();

            return $tempContainer->get(LoggerInterface::class);
        } catch (\Throwable $e) {
            // If logger creation fails, return null to disable component scan logging
            return null;
        }
    }

    /**
     * Configure default component scan cache based on environment variables.
     *
     * Environment variables:
     * - COMPONENT_SCAN_CACHE_ENABLED: "true" to enable caching (default: "true")
     * - COMPONENT_SCAN_CACHE_TYPE: "ephemeral" (memory) or "file" (default: "ephemeral")
     * - COMPONENT_SCAN_CACHE_DIR: Directory for file cache (default: sys_get_temp_dir()/kuiper-component-scan)
     */
    private function configureComponentScanCache(ContainerBuilder $builder): void
    {
        // Check if caching is enabled via environment variable (default: true)
        $cacheEnabled = 'true' === env('COMPONENT_SCAN_CACHE_ENABLED', 'true');

        if (!$cacheEnabled) {
            // Explicitly disable caching by setting null
            $builder->setComponentScanCache(null);

            return;
        }

        // Determine cache type (default: ephemeral/memory)
        $cacheType = env('COMPONENT_SCAN_CACHE_TYPE', 'ephemeral');

        $cache = match ($cacheType) {
            'file' => $this->createFileCache(),
            default => $this->createEphemeralCache(),
        };

        $builder->setComponentScanCache($cache);
    }

    /**
     * Create ephemeral (in-memory) cache for component scanning.
     * Suitable for single-request scenarios.
     */
    private function createEphemeralCache(): CacheItemPoolInterface
    {
        $driver = new Ephemeral(['maxItems' => 1000]);

        return new CacheItemPool($driver);
    }

    /**
     * Create file-based cache for component scanning.
     * Suitable for multi-request scenarios with cache persistence.
     */
    private function createFileCache(): CacheItemPoolInterface
    {
        $cacheDir = env('COMPONENT_SCAN_CACHE_DIR', sys_get_temp_dir().'/kuiper-component-scan');
        $driver = new FileDriver(['dir' => $cacheDir, 'ttl' => 3600]);

        return new CacheItemPool($driver);
    }

    private function loadConfig(): Config
    {
        $config = Config::create([
            'application' => [
                'env' => env('APP_ENV', 'dev'),
                'name' => env('APP_NAME', 'app'),
                'config_file' => env('APP_CONFIG_FILE', $this->getBasePath().'/src/config.php'),
                'container_config' => env('APP_CONTAINER_CONFIG', $this->getBasePath().'/src/container.php'),
                'base_path' => $this->getBasePath(),
                'logging' => [
                    'path' => env('LOGGING_PATH', $this->getBasePath().'/logs'),
                ],
            ],
            'ENV' => array_merge($_ENV, $_SERVER),
        ]);
        $configFile = $config->getString('application.config_file');
        if (file_exists($configFile)) {
            $config->merge(require $configFile);
        }

        return $config;
    }
}
