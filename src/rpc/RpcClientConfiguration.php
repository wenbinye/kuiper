<?php

declare(strict_types=1);

namespace kuiper\rpc;

use function DI\factory;

use GuzzleHttp\Client;
use kuiper\di\attribute\Configuration;
use kuiper\di\ComponentCollection;
use kuiper\di\DefinitionConfiguration;
use kuiper\helper\ConfigAwareInterface;
use kuiper\helper\ConfigAwareTrait;
use kuiper\reflection\ReflectionDocBlockFactoryInterface;
use kuiper\rpc\attribute\RpcClient;
use kuiper\rpc\client\DefaultRpcRequestHandler;
use kuiper\rpc\client\ProxyGenerator;
use kuiper\rpc\client\RpcExecutorFactory;
use kuiper\rpc\codec\CodecRegistry;
use kuiper\rpc\codec\HttpJsonRpcCodec;
use kuiper\rpc\codec\RequestCodecInterface;
use kuiper\rpc\codec\ResponseCodecInterface;
use kuiper\rpc\transporter\GuzzleHttpTransporter;
use kuiper\serializer\SerializerInterface;
use Psr\Container\ContainerInterface;

#[Configuration(dependsOn: [
    \kuiper\serializer\SerializerConfiguration::class,
    \kuiper\reflection\ReflectionConfiguration::class,
])]
class RpcClientConfiguration implements DefinitionConfiguration, ConfigAwareInterface
{
    use ConfigAwareTrait;

    public function getDefinitions(): array
    {
        $this->config->mergeWhenAbsent([
            'application' => [
                'rpc' => [
                    'default' => [
                        'protocol' => 'http',
                        'serialization' => 'jsonrpc',
                        'host' => 'localhost',
                        'port' => 8080,
                        'path' => '/rpc',
                    ],
                    'services' => [],
                ],
            ],
        ]);

        return $this->createRpcClientProxies();
    }

    /**
     * @return array<mixed>
     */
    private function createRpcClientProxies(): array
    {
        $self = $this;
        $definitions = [];
        foreach (ComponentCollection::getComponents(RpcClient::class) as $component) {
            $interfaceName = $component->getComponentClass()->getName();
            $rpcClientAttribute = $component->getComponentAttribute();
            $definitions[$interfaceName] = factory(
                function (ContainerInterface $container) use ($self, $interfaceName, $rpcClientAttribute) {
                    if (!$rpcClientAttribute instanceof RpcClient) {
                        throw new \InvalidArgumentException(sprintf('Invalid RpcClient attribute for %s', $interfaceName));
                    }
                    $executorFactory = $self->createExecutorFactory($container, $rpcClientAttribute);
                    $proxyGenerator = new ProxyGenerator();
                    /** @var class-string $interfaceName */
                    $generated = $proxyGenerator->generate($interfaceName);
                    $generated->eval();

                    return new ($generated->getClassName())($executorFactory);
                }
            );
        }

        return $definitions;
    }

    private function createExecutorFactory(
        ContainerInterface $container,
        RpcClient $rpcClient,
    ): RpcExecutorFactory {
        /** @var array<string, mixed> $rpcConfig */
        $rpcConfig = $this->config->get('application.rpc', []);
        $defaultConfig = $rpcConfig['default'] ?? [];

        // 从 services 数组中匹配配置
        $services = $rpcConfig['services'] ?? [];
        $normalizedServices = [];
        if (is_array($services)) {
            foreach ($services as $serviceConfig) {
                if (!is_array($serviceConfig)) {
                    continue;
                }
                $entry = [];
                foreach ($serviceConfig as $key => $value) {
                    if (is_string($key)) {
                        $entry[$key] = $value;
                    }
                }
                $normalizedServices[] = $entry;
            }
        }
        $serviceConfig = $this->matchServiceConfig($normalizedServices, $rpcClient);

        // Env 覆盖（Env > serviceConfig > default）
        $envOptions = $this->envOptions($rpcClient);
        $config = array_merge(
            is_array($defaultConfig) ? $defaultConfig : [],
            $serviceConfig,
            $envOptions
        );

        // 构建 endpoint（使用 protocol 配置）
        $protocol = $config['protocol'] ?? 'http';
        if (!is_string($protocol)) {
            throw new \InvalidArgumentException('RPC protocol must be a string, got '.get_debug_type($protocol));
        }
        $host = $config['host'] ?? 'localhost';
        $port = (int) ($config['port'] ?? 8080);
        $path = $config['path'] ?? '/rpc';

        if ('http' !== $protocol) {
            throw new \InvalidArgumentException("Unsupported RPC protocol: {$protocol}. v1 only supports 'http'.");
        }

        $scheme = (($config['tls'] ?? false) || 443 === $port) ? 'https' : 'http';
        $endpoint = "{$scheme}://{$host}:{$port}{$path}";

        // 创建 transporter
        $httpClient = new Client(['base_uri' => $endpoint]);
        $transporter = new GuzzleHttpTransporter($httpClient);

        // 创建 handler（支持序列化类型）
        $codecRegistry = new CodecRegistry($this->createCodecs($rpcClient));
        $handler = new DefaultRpcRequestHandler($transporter, $codecRegistry);

        // 获取依赖
        $serializer = $container->get(SerializerInterface::class);
        if (!$serializer instanceof SerializerInterface) {
            throw new \RuntimeException('SerializerInterface is not available');
        }
        $reflectionFactory = $container->get(ReflectionDocBlockFactoryInterface::class);
        if (!$reflectionFactory instanceof ReflectionDocBlockFactoryInterface) {
            $reflectionFactory = null;
        }

        return new RpcExecutorFactory(
            $handler,
            [],
            null,
            $serializer,
            $reflectionFactory,
        );
    }

    /**
     * @return array<int, RequestCodecInterface&ResponseCodecInterface>
     */
    private function createCodecs(RpcClient $rpcClient): array
    {
        $serialization = $rpcClient->getSerialization() ?: 'jsonrpc';

        return match ($serialization) {
            'jsonrpc' => [new HttpJsonRpcCodec()],
            default => [new HttpJsonRpcCodec()],
        };
    }

    /**
     * 从 services 数组中匹配配置（匹配 ns + service，version 精确匹配优先）.
     *
     * @param array<int, array<string, mixed>> $services
     *
     * @return array<mixed>
     */
    private function matchServiceConfig(array $services, RpcClient $rpcClient): array
    {
        $wildcardMatch = [];
        foreach ($services as $serviceConfig) {
            $ns = $serviceConfig['ns'] ?? '';
            $service = $serviceConfig['service'] ?? '';
            $version = $serviceConfig['version'] ?? '';

            if ($ns !== $rpcClient->getNs() || $service !== $rpcClient->getService()) {
                continue;
            }

            // 精确版本匹配，立即返回
            if ('' !== $version && $version === $rpcClient->getVersion()) {
                return $serviceConfig;
            }

            // 空 version = 通配，记录但继续查找精确匹配
            if ('' === $version) {
                $wildcardMatch = $serviceConfig;
            }
        }

        return $wildcardMatch;
    }

    /**
     * @return array<mixed>
     */
    private function envOptions(RpcClient $rpcClient): array
    {
        // 格式: RPC_{NS}_{SERVICE}__{KEY}
        $parts = array_filter([$rpcClient->getNs(), $rpcClient->getService()]);
        $prefix = 'RPC_'.str_replace(['.', '\\'], '_', strtoupper(implode('_', $parts))).'__';
        $options = [];
        foreach ($_ENV as $key => $value) {
            if (str_starts_with($key, $prefix)) {
                $name = strtolower(substr($key, strlen($prefix)));
                $options[$name] = $value;
            }
        }

        return $options;
    }
}
