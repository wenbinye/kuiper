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

namespace kuiper\logger;

use Monolog\Formatter\FormatterInterface;
use Monolog\Handler\FormattableHandlerInterface;
use Monolog\Handler\HandlerInterface;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Handler\StreamHandler;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

class LoggerFactory implements LoggerFactoryInterface
{
    private const ROOT = '__root';

    private const ROOT_LOGGER = 'root';

    /**
     * @var LoggerInterface[]
     */
    private array $loggers;

    /**
     * @var array<mixed>
     */
    private array $logLevels;
    /**
     * @var array<mixed>
     */
    private array $logNames;

    /**
     * Creates a new LoggerFactory instance.
     *
     * @param ContainerInterface $container     The DI container for creating handlers and processors
     * @param array<mixed>       $loggingConfig The logging configuration array
     *
     * @throws \InvalidArgumentException if 'loggers.root' is not configured
     */
    public function __construct(private readonly ContainerInterface $container, array $loggingConfig)
    {
        if (!isset($loggingConfig['loggers'][self::ROOT_LOGGER])) {
            throw new \InvalidArgumentException('loggers.root is required');
        }
        $this->createLoggers($loggingConfig['loggers']);
        $this->logLevels = self::createLogConfig($loggingConfig['level'] ?? [], [$this, 'validateLogLevels']);
        $this->logNames = self::createLogConfig($loggingConfig['logger'] ?? [], [$this, 'validateLogNames']);
    }

    /**
     * Creates a logger instance for the given class name.
     *
     * The logger is selected based on:
     * 1. Logger name configuration (if configured for the class/namespace)
     * 2. Log level configuration (if configured for the class/namespace)
     * 3. Falls back to the root logger
     *
     * @param string|null $className The fully qualified class name, or null for root logger
     *
     * @return LoggerInterface The logger instance, possibly wrapped with level filtering
     */
    public function create(?string $className = null): LoggerInterface
    {
        $logLevel = $this->getLogLevel($className);
        $logger = $this->getLogger($className);

        return isset($logLevel) ? new Logger($logger, $logLevel) : $logger;
    }

    /**
     * Gets all created logger instances.
     *
     * @return LoggerInterface[] Array of all logger instances
     */
    public function getLoggers(): array
    {
        return array_values($this->loggers);
    }

    private function getLogLevel(?string $className): ?string
    {
        if (!isset($className)) {
            return null;
        }

        return $this->getLogConfig($className, $this->logLevels);
    }

    private function getLogger(?string $className): LoggerInterface
    {
        if (!isset($className)) {
            return $this->loggers[self::ROOT_LOGGER];
        }
        $logName = $this->getLogConfig($className, $this->logNames);

        return $this->loggers[$logName] ?? $this->loggers[self::ROOT_LOGGER];
    }

    /**
     * @param array<mixed> $logConfig
     */
    private function getLogConfig(string $className, array $logConfig): ?string
    {
        $parts = explode('\\', trim($className, '\\'));

        $i = 0;
        while (isset($parts[$i], $logConfig[$parts[$i]]) && is_array($logConfig[$parts[$i]])) {
            $logConfig = $logConfig[$parts[$i]];
            ++$i;
        }
        $config = isset($logConfig[self::ROOT]) ? $logConfig[self::ROOT] : null;

        return is_string($config) ? $config : null;
    }

    /**
     * @param array<mixed> $config
     *
     * @return array<mixed>
     */
    public static function createLogConfig(array $config, callable $checker): array
    {
        $logConfig = [];
        foreach ($config as $name => $value) {
            if (!is_string($name)) {
                throw new \InvalidArgumentException('Log config value should only contain string key');
            }
            if (is_array($value)) {
                $checker($value, $name);
                $logConfig[$name] = $value;
            } else {
                $checker([self::ROOT => $value], $name);
                $subConfig = &$logConfig;
                $parts = explode('\\', $name);
                $parts = array_filter($parts, static fn ($part) => '' !== $part); // Filter empty strings
                while ($parts) {
                    $first = array_shift($parts);
                    if (self::ROOT === $first) {
                        throw new \InvalidArgumentException("The namespace '$name' is invalid");
                    }
                    if (!isset($subConfig[$first])) {
                        $subConfig[$first] = [];
                    }
                    $subConfig = &$subConfig[$first];
                }
                $subConfig[self::ROOT] = $value;
            }
        }

        return $logConfig;
    }

    /**
     * @param array<mixed> $logLevels
     */
    private function validateLogLevels(array $logLevels, string $prefix): void
    {
        foreach ($logLevels as $item => $level) {
            if (!is_string($item)) {
                throw new \InvalidArgumentException('Log level should only contain string key');
            }
            if (self::ROOT === $item) {
                if (null === Logger::getLevel($level)) {
                    throw new \InvalidArgumentException("Invalid log level '$level' for '$prefix.$item'");
                }
            } elseif (is_array($level)) {
                self::validateLogLevels($level, $prefix.'.'.$item);
            } else {
                throw new \InvalidArgumentException('Invalid log level config');
            }
        }
    }

    /**
     * @param array<mixed> $logNames
     */
    private function validateLogNames(array $logNames, string $prefix): void
    {
        foreach ($logNames as $item => $name) {
            if (!is_string($item)) {
                throw new \InvalidArgumentException('Log name should only contain string key');
            }
            if (self::ROOT === $item) {
                if (!isset($this->loggers[$name])) {
                    throw new \InvalidArgumentException("Invalid log name '$name' for '$prefix.$item'");
                }
            } elseif (is_array($name)) {
                self::validateLogNames($name, $prefix.'.'.$item);
            } else {
                throw new \InvalidArgumentException('Invalid log name config');
            }
        }
    }

    /**
     * Creates and validates all logger instances from configuration.
     *
     * @param array<mixed> $loggers Array of logger configurations indexed by logger name
     *
     * @throws \InvalidArgumentException if logger name is invalid or configuration is malformed
     */
    private function createLoggers(array $loggers): void
    {
        foreach ($loggers as $name => $logConfig) {
            if (!is_string($name) || empty($name)) {
                throw new \InvalidArgumentException('Logger name must be a non-empty string');
            }

            if (!is_array($logConfig)) {
                throw new \InvalidArgumentException("Logger config for '$name' must be an array");
            }

            try {
                $this->loggers[$name] = $this->createLogger($logConfig);
            } catch (\InvalidArgumentException $e) {
                throw new \InvalidArgumentException("Invalid logger config for '$name': ".$e->getMessage(), 0, $e);
            }
        }
    }

    /**
     * Parses a log level string to its Monolog constant value.
     *
     * @param string $level The log level name (e.g., 'info', 'debug', 'error')
     *
     * @return int The Monolog log level constant value
     *
     * @throws \InvalidArgumentException if the log level name is invalid
     */
    /**
     * @return int<0, 600>
     */
    private function parseLogLevel(string $level): int
    {
        $level = strtoupper($level);
        $constant = \Monolog\Logger::class.'::'.$level;

        if (!defined($constant)) {
            throw new \InvalidArgumentException("Invalid log level '$level'");
        }

        return constant($constant);
    }

    /**
     * Creates a Monolog logger instance from configuration settings.
     *
     * @param array<mixed> $settings Logger configuration settings
     *
     * @return LoggerInterface The configured logger instance
     *
     * @throws \InvalidArgumentException if configuration is invalid
     */
    private function createLogger(array $settings): LoggerInterface
    {
        $logger = new \Monolog\Logger($settings['name'] ?? 'unnamed');
        // disable infinite logging loops, because coroutine reenter addRecord function
        $logger->useLoggingLoopDetection(false);
        $logLevel = $this->parseLogLevel($settings['level'] ?? 'error');

        if (!empty($settings['console'])) {
            $logger->pushHandler(new StreamHandler('php://stderr', $logLevel));
        }
        if (isset($settings['file'])) {
            $logger->pushHandler($this->createFileHandler($settings['file'], $logLevel, $settings['rotate'] ?? null));
        }
        if (isset($settings['handlers'])) {
            foreach ($settings['handlers'] as $handlerSetting) {
                if ($handlerSetting['handler']) {
                    $logger->pushHandler($this->createHandler($handlerSetting));
                } else {
                    throw new \InvalidArgumentException('handler is required');
                }
            }
        }
        if (isset($settings['processors']) && is_array($settings['processors'])) {
            foreach ($settings['processors'] as $processor) {
                $logger->pushProcessor($this->createObject($processor));
            }
        }

        return $logger;
    }

    /**
     * Creates a file or rotating file handler with directory validation.
     *
     * @param string   $logFile  The path to the log file
     * @param int      $logLevel The Monolog log level
     * @param int|null $maxFiles Maximum number of files to keep (for rotating handler), or null for non-rotating
     *
     * @return StreamHandler|RotatingFileHandler The file handler instance
     *
     * @throws \InvalidArgumentException if directory cannot be created or is not writable
     */
    private function createFileHandler(string $logFile, int $logLevel, ?int $maxFiles = null): StreamHandler
    {
        $logDir = dirname($logFile);
        if (!is_dir($logDir)) {
            if (!@mkdir($logDir, 0775, true) && !is_dir($logDir)) {
                throw new \InvalidArgumentException("Cannot create log directory: $logDir");
            }
        }
        if (!is_writable($logDir)) {
            throw new \InvalidArgumentException("Log directory is not writable: $logDir");
        }

        if (null !== $maxFiles) {
            // @phpstan-ignore argument.type
            return new RotatingFileHandler($logFile, $maxFiles, $logLevel);
        }

        // @phpstan-ignore argument.type
        return new StreamHandler($logFile, $logLevel);
    }

    /**
     * @param array<mixed> $handlerSetting
     */
    private function createHandler(array $handlerSetting): HandlerInterface
    {
        /** @var HandlerInterface $handler */
        $handler = $this->createObject($handlerSetting['handler']);
        if (isset($handlerSetting['formatter']) && $handler instanceof FormattableHandlerInterface) {
            /** @var FormatterInterface $formatter */
            $formatter = $this->createObject($handlerSetting['formatter']);
            $handler->setFormatter($formatter);
        }

        return $handler;
    }

    /**
     * @param array<mixed> $definition
     */
    private function createObject(string|array $definition): mixed
    {
        if (is_string($definition)) {
            return $this->container->get($definition);
        }
        if (isset($definition['class'])) {
            $class = $definition['class'];
            $args = $definition['constructor'] ?? [];
            if (!empty($args) && !isset($args[0])) {
                $args = $this->resolveConstructorParameters($class, $args);
            }

            return new $class(...$args);
        }
        throw new \InvalidArgumentException('Invalid config');
    }

    /**
     * @param array<mixed> $args
     *
     * @return array<mixed>
     */
    private function resolveConstructorParameters(string $class, array $args): array
    {
        $reflectionClass = new \ReflectionClass($class);
        $parameters = [];
        $constructor = $reflectionClass->getConstructor();
        if (isset($constructor)) {
            foreach ($constructor->getParameters() as $parameter) {
                if (array_key_exists($parameter->getName(), $args)) {
                    $parameters[] = $args[$parameter->getName()];
                } elseif ($parameter->isOptional()) {
                    $parameters[] = $parameter->getDefaultValue();
                } else {
                    throw new \InvalidArgumentException("Parameter '{$parameter->getName()}' of $class constructor is required. ".'Available parameters: '.implode(', ', array_keys($args)));
                }
            }
        }

        return $parameters;
    }
}
