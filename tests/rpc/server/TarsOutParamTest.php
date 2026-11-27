<?php

declare(strict_types=1);

namespace kuiper\rpc\tests\server;

use kuiper\rpc\attribute\RpcClient;
use kuiper\rpc\client\ProxyGenerator;
use kuiper\rpc\client\RpcExecutorFactoryInterface;
use kuiper\rpc\client\RpcExecutorInterface;
use kuiper\rpc\client\RpcRequestFactory;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\server\DefaultRpcServerResponseFactory;
use kuiper\rpc\server\RpcServerRpcRequestHandler;
use kuiper\rpc\server\ServiceRegistry;
use kuiper\serializer\Serializer;
use PHPUnit\Framework\TestCase;

/**
 * TARS 多输出参数（PHP 引用参数）端到端：
 * 服务端收集 out 参数 → 报文回传 → 客户端代理回填.
 */
class TarsOutParamTest extends TestCase
{
    public function testServerCollectsOutParams(): void
    {
        $handler = $this->createHandler();

        $response = $handler->handle($this->createRequest('multi', ['id' => 5]));

        $this->assertNull($response->getError());
        // 按参数名返回：["" => 返回值, "errorMsg" => ..., "count" => ...]
        $this->assertTrue($response->getResult()['']);
        $this->assertSame('ok-5', $response->getResult()['errorMsg']);
        $this->assertSame(10, $response->getResult()['count']);
    }

    public function testServerStillWorksForMethodsWithoutOutParams(): void
    {
        $handler = $this->createHandler();

        $response = $handler->handle($this->createRequest('single', ['id' => 5]));

        $this->assertNull($response->getError());
        $this->assertSame(['id=5'], $response->getResult());
    }

    public function testClientProxyFillsOutParamVariables(): void
    {
        $handler = $this->createHandler();

        // 真实服务端 handler 作为传输层，验证 代理 → 执行器 → 服务端 → 代理回填 的完整链路
        $executorFactory = new class($handler) implements RpcExecutorFactoryInterface {
            public function __construct(private readonly RpcServerRpcRequestHandler $handler)
            {
            }

            public function createExecutor(object $proxy, string $method, array $args): RpcExecutorInterface
            {
                $request = (new RpcRequestFactory(new Serializer()))->createRequest($proxy, $method, $args);
                $handler = $this->handler;

                return new class($request, $handler) implements RpcExecutorInterface {
                    public function __construct(
                        private readonly RpcRequestInterface $request,
                        private readonly RpcServerRpcRequestHandler $handler,
                    ) {
                    }

                    public function execute(): mixed
                    {
                        return $this->executeAll()[0] ?? null;
                    }

                    public function executeAll(): array
                    {
                        $response = $this->handler->handle($this->request);
                        $error = $response->getError();
                        if (null !== $error) {
                            throw $error;
                        }

                        $result = $response->getResult();
                        // 模拟 TARS 报文：按参数名返回 {"": ret, "errorMsg": ..., "count": ...}
                        // 这里直接按位置展开，便于代理的列表解构回填
                        $ordered = [$result[''] ?? ($result[0] ?? null)];
                        foreach ($result as $key => $value) {
                            if (is_string($key) && '' !== $key) {
                                $ordered[] = $value;
                            }
                        }

                        return array_is_list($result) ? $result : $ordered;
                    }
                };
            }
        };

        $generated = (new ProxyGenerator())->generate(OutParamClient::class);
        $generated->eval();
        $className = $generated->getClassName();
        /** @var OutParamClient $client */
        $client = new $className($executorFactory);

        $errorMsg = null;
        $count = null;
        $result = $client->multi(7, $errorMsg, $count);

        $this->assertTrue($result);
        $this->assertSame('ok-7', $errorMsg);
        $this->assertSame(14, $count);
    }

    private function createHandler(): RpcServerRpcRequestHandler
    {
        $registry = new ServiceRegistry();
        $registry->register('Demo', new OutParamService());

        return new RpcServerRpcRequestHandler($registry, new DefaultRpcServerResponseFactory());
    }

    private function createRequest(string $method, array $args): RpcRequestInterface
    {
        return (new RpcRequestFactory(new Serializer()))->createRequest(
            new OutParamService(),
            $method,
            $args
        );
    }
}

#[RpcClient(service: 'Demo')]
interface OutParamClient
{
    public function multi(int $id, ?string &$errorMsg, ?int &$count): bool;

    public function single(int $id): string;
}

class OutParamService implements OutParamClient
{
    public function multi(int $id, ?string &$errorMsg, ?int &$count): bool
    {
        $errorMsg = 'ok-'.$id;
        $count = $id * 2;

        return true;
    }

    public function single(int $id): string
    {
        return 'id='.$id;
    }
}
