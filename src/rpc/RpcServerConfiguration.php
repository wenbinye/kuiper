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

namespace kuiper\rpc;

use function DI\autowire;
use function DI\factory;

use kuiper\di\attribute\Configuration;
use kuiper\di\ComponentCollection;
use kuiper\di\DefinitionConfiguration;
use kuiper\helper\ConfigAwareInterface;
use kuiper\helper\ConfigAwareTrait;

use function kuiper\helper\env;

use kuiper\reflection\ReflectionDocBlockFactoryInterface;
use kuiper\rpc\attribute\RpcService;
use kuiper\rpc\codec\CodecRegistry;
use kuiper\rpc\codec\HttpJsonRpcCodec;
use kuiper\rpc\codec\LegacyHttpJsonRpcCodec;
use kuiper\rpc\codec\TcpJsonRpcCodec;
use kuiper\rpc\message\ServiceLocatorImpl;
use kuiper\rpc\server\DefaultRpcServerResponseFactory;
use kuiper\rpc\server\InMemoryServiceRegistry;
use kuiper\rpc\server\JsonRpcHttpApplication;
use kuiper\rpc\server\JsonRpcHttpRequestHandler;
use kuiper\rpc\server\RpcArgumentResolver;
use kuiper\rpc\server\RpcServer;
use kuiper\rpc\server\RpcServerResponseFactoryInterface;
use kuiper\rpc\server\RpcServerRpcRequestHandler;
use kuiper\rpc\server\ServiceRegistryInterface;
use kuiper\runtime\MappedRequestHandler;
use kuiper\serializer\NormalizerInterface;
use kuiper\web\HttpMessageFactoryConfiguration;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;

#[Configuration(dependsOn: [HttpMessageFactoryConfiguration::class])]
class RpcServerConfiguration implements DefinitionConfiguration, ConfigAwareInterface
{
    use ConfigAwareTrait;

    public function getDefinitions(): array
    {
        $this->config->mergeWhenAbsent([
            'application' => [
                'rpc' => [
                    'server' => [
                        'path' => env('RPC_SERVER_PATH', '/rpc'),
                        'codec' => env('RPC_SERVER_CODEC', 'default'),
                        'services' => [],
                    ],
                ],
            ],
        ]);

        return [
            ServiceRegistryInterface::class => factory([$this, 'createServiceRegistry']),
            RpcServerResponseFactoryInterface::class => autowire(DefaultRpcServerResponseFactory::class),
            CodecRegistry::class => factory([$this, 'createCodecRegistry']),
            RpcServer::class => factory([$this, 'createRpcServer']),
            JsonRpcHttpRequestHandler::class => factory([$this, 'createHttpRequestHandler']),
            JsonRpcHttpApplication::class => factory([$this, 'createHttpApplication']),
            MappedRequestHandler::class => factory([$this, 'createMappedRequestHandler']),
        ];
    }

    /**
     * 创建服务注册表，注册所有标注 #[RpcService] 的组件和配置声明的服务。
     */
    public function createServiceRegistry(ContainerInterface $container): ServiceRegistryInterface
    {
        $registry = new InMemoryServiceRegistry();

        foreach (ComponentCollection::getComponents(RpcService::class) as $component) {
            // 接口上的 #[RpcService] 只承载元数据，实现类通过 application.rpc.server.services 注册
            if (!$component->getComponentClass()->isInstantiable()) {
                continue;
            }
            /** @var RpcService $attribute */
            $attribute = $component->getComponentAttribute();
            $className = $component->getComponentClass()->getName();
            $serviceName = '' !== $attribute->getService() ? $attribute->getService() : $className;
            $version = '' !== $attribute->getVersion() ? $attribute->getVersion() : '1.0';
            $registry->registerService(
                new ServiceLocatorImpl($serviceName, $attribute->getNs(), $version),
                $container->get($className)
            );
        }

        foreach ($this->config->get('application.rpc.server.services', []) as $key => $service) {
            if (is_string($service)) {
                $service = ['class' => $service];
            }
            if (!is_array($service) || !isset($service['class'])) {
                continue;
            }
            $implementation = $service['implementation'] ?? $service['class'];
            $serviceName = (string) ($service['service'] ?? (is_string($key) ? $key : $service['class']));
            $version = (string) ($service['version'] ?? '1.0');
            $registry->registerService(
                new ServiceLocatorImpl($serviceName, (string) ($service['ns'] ?? ''), $version),
                $container->get($implementation)
            );
        }

        return $registry;
    }

    public function createCodecRegistry(): CodecRegistry
    {
        $codec = (string) $this->config->get('application.rpc.server.codec', 'default');
        $httpCodec = in_array($codec, ['v08', 'legacy-v08'], true)
            ? new LegacyHttpJsonRpcCodec()
            : new HttpJsonRpcCodec();

        return new CodecRegistry([
            $httpCodec,
            new TcpJsonRpcCodec(),
        ]);
    }

    public function createRpcServer(
        ContainerInterface $container,
        CodecRegistry $codecRegistry,
        ServiceRegistryInterface $serviceRegistry,
        RpcServerResponseFactoryInterface $responseFactory,
        ?LoggerInterface $logger = null,
        ?NormalizerInterface $normalizer = null,
        ?ReflectionDocBlockFactoryInterface $docBlockFactory = null,
    ): RpcServer {
        $handler = new RpcServerRpcRequestHandler(
            $serviceRegistry,
            $responseFactory,
            null,
            null !== $normalizer ? new RpcArgumentResolver($normalizer, $docBlockFactory) : null
        );
        if (null !== $logger) {
            $handler->setLogger($logger);
        }
        foreach ((array) $this->config->get('application.rpc.server.middleware', []) as $middleware) {
            $handler->addMiddleware(
                $middleware instanceof middleware\MiddlewareInterface
                    ? $middleware
                    : $container->get($middleware)
            );
        }

        return new RpcServer($codecRegistry, $handler);
    }

    /**
     * 统一的 HTTP 入口：存在 web handler 时按路径/端口分发，否则所有请求交给 JSON-RPC.
     */
    public function createMappedRequestHandler(
        ContainerInterface $container,
        JsonRpcHttpApplication $rpcHandler,
    ): MappedRequestHandler {
        $rpcPath = (string) $this->config->get(
            'application.http.rpc_path',
            $this->config->get('application.rpc.server.path', '/rpc')
        );
        $rpcPort = $this->config->get('application.http.rpc_port')
            ?? $this->config->get('application.rpc.server.port');

        $webHandler = $container->has(RequestHandlerInterface::class)
            ? $container->get(RequestHandlerInterface::class)
            : null;

        $routes = [];
        if (null !== $webHandler) {
            if ('' !== $rpcPath) {
                $routes[] = [MappedRequestHandler::byPathPrefix($rpcPath), $rpcHandler];
            }
            if (null !== $rpcPort) {
                $routes[] = [MappedRequestHandler::byPort((int) $rpcPort), $rpcHandler];
            }
        }

        return new MappedRequestHandler($webHandler ?? $rpcHandler, $routes);
    }

    public function createHttpRequestHandler(
        RpcServer $rpcServer,
        ResponseFactoryInterface $responseFactory,
        ?LoggerInterface $logger = null,
    ): JsonRpcHttpRequestHandler {
        return new JsonRpcHttpRequestHandler($rpcServer, $responseFactory, $logger);
    }

    public function createHttpApplication(
        JsonRpcHttpRequestHandler $requestHandler,
        ResponseFactoryInterface $responseFactory,
    ): JsonRpcHttpApplication {
        $rpcPaths = $this->config->get('application.rpc.server.paths');

        return new JsonRpcHttpApplication(
            $requestHandler,
            $responseFactory,
            is_array($rpcPaths) ? array_values($rpcPaths) : null
        );
    }
}
