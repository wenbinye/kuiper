<?php

declare(strict_types=1);

namespace kuiper;

use kuiper\di\ContainerFactoryInterface;
use kuiper\helper\ComposerJson;
use kuiper\helper\Config;

use function kuiper\helper\env;

use Psr\Container\ContainerInterface;

class Application
{
    private ContainerInterface $container;
    private Config $config;

    private function __construct(
        private readonly ContainerFactoryInterface $containerFactory,
        private readonly string $basePath,
    ) {
        $this->initialize();
    }

    public static function create(?ContainerFactoryInterface $containerFactory = null)
    {
        return new self($containerFactory, self::detectBasePath());
    }

    public function getBasePath(): string
    {
        return $this->basePath;
    }

    public function getContainer(): ContainerInterface
    {
        return $this->container;
    }

    private function initialize(): void
    {
        $this->loadConfig();
        $this->createContainer();
    }

    private function loadConfig(): void
    {
        $this->config = Config::create([
            'application' => [
                'env' => env('APP_ENV', 'dev'),
                'name' => env('APP_NAME', 'app'),
                'config_file' => env('APP_CONFIG_FILE', $this->getBasePath().'/src/config.php'),
                'base_path' => $this->getBasePath(),
                'logging' => [
                    'path' => env('LOGGING_PATH', $this->getBasePath().'/logs'),
                ],
            ],
            'ENV' => array_merge($_ENV, $_SERVER),
        ]);
        $configFile = $this->config->getString('application.config_file');
        if (file_exists($configFile)) {
            $this->config->merge(require $configFile);
        }
    }

    public static function detectBasePath(): string
    {
        $dotenvPath = env('SYMFONY_DOTENV_PATH');
        if (isset($dotenvPath)) {
            $basePath = dirname($dotenvPath);
        } elseif (defined('APP_PATH')) {
            /** @noinspection PhpUndefinedConstantInspection */
            $basePath = APP_PATH;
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
