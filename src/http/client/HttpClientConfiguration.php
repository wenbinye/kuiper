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

namespace kuiper\http\client;

use DI\Attribute\Inject;

use function DI\autowire;
use function DI\factory;

use GuzzleHttp\ClientInterface;
use kuiper\di\attribute\Bean;
use kuiper\di\ComponentCollection;
use kuiper\di\DefinitionConfiguration;
use kuiper\helper\ConfigAwareInterface;
use kuiper\helper\ConfigAwareTrait;

use function kuiper\helper\env;

use kuiper\http\client\attribute\HttpClient;
use Psr\Container\ContainerInterface;

class HttpClientConfiguration implements DefinitionConfiguration, ConfigAwareInterface
{
    use ConfigAwareTrait;

    public function getDefinitions(): array
    {
        $this->config->mergeWhenAbsent([
            'application' => [
                'http_client' => [
                    'default' => [
                        'timeout' => (float) env('HTTP_CLIENT_TIMEOUT', '60.0'),
                        'logging' => 'true' === env('HTTP_CLIENT_LOGGING'),
                        'log_format' => env('HTTP_CLIENT_LOG_FORMAT'),
                        'retry' => (int) env('HTTP_CLIENT_RETRY', '0'),
                    ],
                ],
            ],
        ]);

        return $this->createHttpClientProxy() + [
            HttpClientFactoryInterface::class => autowire(HttpClientFactory::class),
        ];
    }

    /**
     * @param array<mixed> $options
     */
    #[Bean]
    public function httpClient(
        ContainerInterface $container,
        HttpClientFactoryInterface $httpClientFactory,
        #[Inject('application.http_client.default')]
        ?array $options,
    ): ClientInterface {
        if (isset($options['middleware'])) {
            foreach ($options['middleware'] as $i => $middleware) {
                if (is_string($middleware)) {
                    $options['middleware'][$i] = $container->get($middleware);
                }
            }
        }

        return $httpClientFactory->create($options ?? []);
    }

    /**
     * @return array<mixed>
     */
    private function envOptions(string $componentId): array
    {
        $prefix = 'HTTP_CLIENT_'.str_replace(['.', '\\'], '_', strtoupper($componentId)).'__';
        $options = [];
        foreach ($_ENV as $key => $value) {
            if (str_starts_with($key, $prefix)) {
                $name = strtolower(substr($key, strlen($prefix)));
                $options[$name] = $value;
            }
        }

        return $options;
    }

    /**
     * @return array<mixed>
     */
    private function createHttpClientProxy(): array
    {
        $self = $this;
        $definitions = [];
        foreach (ComponentCollection::getComponents(HttpClient::class) as $component) {
            $componentId = $component->getComponentClass()->getName();
            $definitions[$componentId] = factory(function (ContainerInterface $container) use ($self, $component, $componentId) {
                /** @var HttpClient $attribute */
                $attribute = $component->getComponentAttribute();
                $options = $container->get('application.http_client');
                $clientOptions = array_merge($this->envOptions($componentId), $options[$componentId] ?? []);
                if (empty($clientOptions)) {
                    $httpClient = $container->get(ClientInterface::class);
                } else {
                    $httpClient = $self->httpClient(
                        $container,
                        $container->get(HttpClientFactoryInterface::class),
                        array_merge($options['default'] ?? [], $clientOptions)
                    );
                }
                $factory = new HttpProxyClientFactory(
                    $httpClient,
                    $container->get(\kuiper\serializer\NormalizerInterface::class),
                    $container->has(\kuiper\reflection\ReflectionDocBlockFactoryInterface::class)
                        ? $container->get(\kuiper\reflection\ReflectionDocBlockFactoryInterface::class)
                        : null
                );

                if ('' !== $attribute->getResponseParser()) {
                    $factory->setRpcResponseFactory($container->get($attribute->getResponseParser()));
                }

                return $factory->create($component->getComponentClass()->getName());
            });
        }

        $httpClients = $this->config->get('application.http_client', []);
        $defaultOptions = $httpClients['default'] ?? [];
        foreach ($httpClients as $name => $options) {
            if ('default' === $name || isset($definitions[$name])) {
                continue;
            }
            $options += $defaultOptions;
            $definitions[$name] = factory(function (ContainerInterface $container) use ($self, $options): ClientInterface {
                return $self->httpClient($container, $container->get(HttpClientFactoryInterface::class), $options);
            });
        }

        return $definitions;
    }
}
