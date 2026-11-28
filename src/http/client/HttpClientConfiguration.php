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
use kuiper\di\attribute\ConditionalOnClass;
use kuiper\di\ComponentCollection;
use kuiper\di\DefinitionConfiguration;
use kuiper\helper\ConfigAwareInterface;
use kuiper\helper\ConfigAwareTrait;

use function kuiper\helper\env;

use kuiper\http\client\attribute\HttpClient;
use Psr\Container\ContainerInterface;

#[ConditionalOnClass(ClientInterface::class)]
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
        if (isset($options['middleware']) && is_array($options['middleware'])) {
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
                /** @var array<string, mixed> $options */
                $options = $container->get('application.http_client');
                $componentOptions = $options[$componentId] ?? [];
                $defaultOptions = $options['default'] ?? [];
                $clientOptions = array_merge($this->envOptions($componentId), is_array($componentOptions) ? $componentOptions : []);
                if (empty($clientOptions)) {
                    $httpClient = $container->get(ClientInterface::class);
                } else {
                    $httpClientFactory = $container->get(HttpClientFactoryInterface::class);
                    if (!$httpClientFactory instanceof HttpClientFactoryInterface) {
                        throw new \RuntimeException('HttpClientFactoryInterface is not available');
                    }
                    $httpClient = $self->httpClient(
                        $container,
                        $httpClientFactory,
                        array_merge(is_array($defaultOptions) ? $defaultOptions : [], $clientOptions)
                    );
                }
                if (!$httpClient instanceof ClientInterface) {
                    throw new \RuntimeException('Http client is not available');
                }
                $normalizer = $container->get(\kuiper\serializer\NormalizerInterface::class);
                if (!$normalizer instanceof \kuiper\serializer\NormalizerInterface) {
                    throw new \RuntimeException('NormalizerInterface is not available');
                }
                $docBlockFactory = $container->has(\kuiper\reflection\ReflectionDocBlockFactoryInterface::class)
                    ? $container->get(\kuiper\reflection\ReflectionDocBlockFactoryInterface::class)
                    : null;
                if (null !== $docBlockFactory && !$docBlockFactory instanceof \kuiper\reflection\ReflectionDocBlockFactoryInterface) {
                    $docBlockFactory = null;
                }
                $factory = new HttpProxyClientFactory(
                    $httpClient,
                    $normalizer,
                    $docBlockFactory
                );

                if ('' !== $attribute->getResponseParser()) {
                    $responseFactory = $container->get($attribute->getResponseParser());
                    if ($responseFactory instanceof \kuiper\rpc\client\RpcResponseFactoryInterface) {
                        $factory->setRpcResponseFactory($responseFactory);
                    }
                }

                /** @var class-string $className */
                $className = $component->getComponentClass()->getName();

                return $factory->create($className);
            });
        }

        /** @var array<string, mixed> $httpClients */
        $httpClients = $this->config->get('application.http_client', []);
        $defaultOptions = is_array($httpClients['default'] ?? null) ? $httpClients['default'] : [];
        foreach ($httpClients as $name => $options) {
            if ('default' === $name || isset($definitions[$name])) {
                continue;
            }
            $options = (is_array($options) ? $options : []) + $defaultOptions;
            $definitions[$name] = factory(function (ContainerInterface $container) use ($self, $options): ClientInterface {
                $httpClientFactory = $container->get(HttpClientFactoryInterface::class);
                if (!$httpClientFactory instanceof HttpClientFactoryInterface) {
                    throw new \RuntimeException('HttpClientFactoryInterface is not available');
                }

                return $self->httpClient($container, $httpClientFactory, $options);
            });
        }

        return $definitions;
    }
}
