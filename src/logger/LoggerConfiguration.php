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

use DI\Definition\ObjectDefinition;

use function DI\factory;

use kuiper\di\attribute\Bean;
use kuiper\di\BeanAwareInjection;
use kuiper\di\ContainerBuilderAwareInterface;
use kuiper\di\ContainerBuilderAwareTrait;
use kuiper\di\DefinitionConfiguration;
use kuiper\helper\ConfigAwareInterface;
use kuiper\helper\ConfigAwareTrait;

use function kuiper\helper\env;

use kuiper\logger\processor\CoroutineIdProcessor;
use kuiper\swoole\Coroutine;
use Monolog\Formatter\LineFormatter;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Processor\ProcessIdProcessor;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerInterface;

class LoggerConfiguration implements DefinitionConfiguration, ConfigAwareInterface, ContainerBuilderAwareInterface
{
    use ContainerBuilderAwareTrait;
    use ConfigAwareTrait;

    public function getDefinitions(): array
    {
        $this->containerBuilder->addBeanAwareInjection(new BeanAwareInjection(
            LoggerAwareInterface::class,
            'setLogger',
            static function (ObjectDefinition $definition): array {
                return [factory(function (LoggerFactoryInterface $loggerFactory) use ($definition) {
                    return $loggerFactory->create($definition->getClassName());
                })->getDefinition($definition->getClassName().'.logger')];
            }
        ));

        return [
            LoggerInterface::class => factory(static function (LoggerFactoryInterface $loggerFactory): LoggerInterface {
                return $loggerFactory->create();
            }),
        ];
    }

    #[Bean]
    public function loggerFactory(ContainerInterface $container): LoggerFactoryInterface
    {
        $this->config->mergeWhenAbsent([
            'application' => [
                'logging' => [
                    'path' => env('LOGGING_PATH'),
                    'loggers' => [
                        'root' => [
                            'console' => 'true' === env('LOGGING_CONSOLE'),
                            'level' => env('LOGGING_LEVEL', 'info'),
                            'log_file' => env('LOGGING_LOG_FILE', 'default.log'),
                            'error_log_file' => env('LOGGING_ERROR_LOG_FILE', 'error.log'),
                            'processors' => Coroutine::isEnabled() ? [CoroutineIdProcessor::class] : [ProcessIdProcessor::class],
                        ],
                    ],
                ],
            ],
        ]);
        $loggingConfig = $this->config->get('application.logging');
        $loggingConfig['loggers']['root'] = $this->createRootLogger($this->config->get('application.name', 'app'), $loggingConfig);

        return new LoggerFactory($container, $loggingConfig);
    }

    protected function createRootLogger(string $name, array $config): array
    {
        $rootLoggerConfig = $config['loggers']['root'] ?? [];
        $loggerLevel = Level::fromName($rootLoggerConfig['level'] ?? 'error');
        $handlers = [];
        if (!empty($rootLoggerConfig['console'])) {
            $handlers[] = [
                'handler' => [
                    'class' => StreamHandler::class,
                    'constructor' => [
                        'stream' => 'php://stderr',
                        'level' => $loggerLevel,
                    ],
                ],
                'formatter' => [
                    'class' => LineFormatter::class,
                    'constructor' => [
                        'allowInlineLineBreaks' => true,
                    ],
                ],
            ];
        }
        if (isset($config['path'])) {
            if (!empty($rootLoggerConfig['log_file'])) {
                $handlers[] = [
                    'handler' => [
                        'class' => StreamHandler::class,
                        'constructor' => [
                            'stream' => $config['path'].'/'.$rootLoggerConfig['log_file'],
                            'level' => $loggerLevel,
                        ],
                    ],
                ];
            }
            if (!empty($rootLoggerConfig['error_log_file'])) {
                $handlers[] = [
                    'handler' => [
                        'class' => StreamHandler::class,
                        'constructor' => [
                            'stream' => $config['path'].'/'.$rootLoggerConfig['error_log_file'],
                            'level' => Level::Error,
                        ],
                    ],
                ];
            }
        }

        return [
            'name' => $name,
            'handlers' => $handlers,
            'processors' => $rootLoggerConfig['processors'] ?? [],
        ];
    }

    public static function createAccessLogger(string $logFileName): array
    {
        return self::createLogger($logFileName, false);
    }

    public static function createJsonLogger(string $logFileName): array
    {
        return self::createLogger($logFileName, true);
    }

    private static function createLogger(string $logFileName, bool $messageOnly): array
    {
        $logger = [
            'handlers' => [
                [
                    'handler' => [
                        'class' => StreamHandler::class,
                        'constructor' => [
                            'stream' => $logFileName,
                        ],
                    ],
                    'formatter' => [
                        'class' => LineFormatter::class,
                        'constructor' => [
                            'format' => $messageOnly ? "%message%\n" : "%message% %context% %extra%\n",
                        ],
                    ],
                ],
            ],
        ];
        if (!$messageOnly) {
            $logger['processors'] = Coroutine::isEnabled() ? [CoroutineIdProcessor::class] : [ProcessIdProcessor::class];
        }

        return $logger;
    }
}
