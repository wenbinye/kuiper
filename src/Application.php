<?php

declare(strict_types=1);

namespace kuiper;

use kuiper\di\ConfigDefinitionSource;
use kuiper\di\ContainerBuilder;
use kuiper\helper\ComposerJson;
use kuiper\helper\Config;

use function kuiper\helper\env;

use Psr\Container\ContainerInterface;

class Application
{
    private ContainerInterface $container;
    private Config $config;

    private function __construct(
        private readonly string $basePath,
        array $config = [],
    ) {
        $this->initialize($config);
    }

    public static function create(array $config = []): self
    {
        return new self(self::detectBasePath(), $config);
    }

    public function getBasePath(): string
    {
        return $this->basePath;
    }

    public function getContainer(): ContainerInterface
    {
        return $this->container;
    }

    private function initialize(array $config): void
    {
        $this->loadConfig($config);
        $this->createContainer();
    }

    private function createContainer(): void
    {
        $classLoader = require $this->basePath.'/vendor/autoload.php';
        $composerJson = ComposerJson::read($this->basePath.'/composer.json');
        $configFile = $composerJson->getString(
            'extra.kuiper.config-file',
            $this->config->getString('application.container_config')
        );
        $builder = new ContainerBuilder($classLoader, $this->config);
        if (file_exists($configFile)) {
            $config = require $configFile;
            if (!empty($config['configuration'])) {
                foreach ($config['configuration'] as $configurationBean) {
                    if (is_string($configurationBean)) {
                        $configurationBean = new $configurationBean();
                    }
                    $builder->addConfiguration($configurationBean);
                }
            }
            if (!empty($config['component_scan'])) {
                $builder->componentScan($config['component_scan']);
            }
        }
        $builder->addDefinitions(new ConfigDefinitionSource($this->config));

        $this->container = $builder->build();
        $this->config->replacePlaceholder(static function (string $key) {
            return !str_starts_with($key, 'ENV.');
        });
    }

    private function loadConfig(array $config): void
    {
        $this->config = Config::create([
            'application' => [
                'env' => env('APP_ENV', 'dev'),
                'name' => env('APP_NAME', 'app'),
                'config_file' => env('APP_CONFIG_FILE', 'src/config.php'),
                'container_config' => env('APP_CONTAINER_CONFIG', 'src/container.php'),
                'base_path' => $this->getBasePath(),
                'logging' => [
                    'path' => env('LOGGING_PATH', $this->getBasePath().'/logs'),
                ],
            ],
            'ENV' => array_merge($_ENV, $_SERVER),
        ]);
        $this->config->merge($config);
        $configFile = $this->config->getString('application.config_file');
        if (file_exists($configFile)) {
            $this->config->merge(require $configFile);
        }
    }

    public static function detectBasePath(): string
    {
        $dotenvPath = env('SYMFONY_DOTENV_PATH');
        if (defined('APP_PATH')) {
            $basePath = APP_PATH;
        } elseif (isset($dotenvPath)) {
            $basePath = dirname($dotenvPath);
        } else {
            $pos = strrpos(__DIR__, '/vendor/');
            if (false !== $pos) {
                $basePath = dirname(ComposerJson::detect(substr(__DIR__, 0, $pos)));
            } else {
                $basePath = env('APP_PATH');
            }
        }

        if (!isset($basePath)) {
            throw new \InvalidArgumentException('Cannot detect project path, please set APP_PATH environment variable');
        }
        if (!file_exists($basePath.'/vendor/autoload.php')
            || !file_exists($basePath.'/composer.json')) {
            throw new \InvalidArgumentException("Cannot detect project path, expected composer.json in $basePath");
        }

        return $basePath;
    }
}
