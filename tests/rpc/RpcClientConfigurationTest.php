<?php

declare(strict_types=1);

namespace kuiper\rpc\tests;

use kuiper\helper\Config;
use kuiper\rpc\attribute\RpcClient;
use kuiper\rpc\RpcClientConfiguration;
use PHPUnit\Framework\TestCase;

class RpcClientConfigurationTest extends TestCase
{
    private RpcClientConfiguration $configuration;
    private array $envKeys = [];

    protected function setUp(): void
    {
        $this->configuration = new RpcClientConfiguration();
        $this->configuration->setConfig(Config::create());
    }

    protected function tearDown(): void
    {
        foreach ($this->envKeys as $key) {
            unset($_ENV[$key]);
        }
        $this->envKeys = [];
    }

    // --- matchServiceConfig 测试 ---

    public function testExactVersionMatch(): void
    {
        $rpcClient = new RpcClient(ns: 'order', service: 'OrderService', version: '1.0');
        $services = [
            ['ns' => 'order', 'service' => 'OrderService', 'version' => '', 'host' => 'wildcard'],
            ['ns' => 'order', 'service' => 'OrderService', 'version' => '1.0', 'host' => 'exact'],
        ];

        $result = $this->invokeMethod($this->configuration, 'matchServiceConfig', [$services, $rpcClient]);
        $this->assertSame('exact', $result['host']);
    }

    public function testWildcardVersionMatch(): void
    {
        $rpcClient = new RpcClient(ns: 'order', service: 'OrderService', version: '2.0');
        $services = [
            ['ns' => 'order', 'service' => 'OrderService', 'version' => '', 'host' => 'wildcard'],
        ];

        $result = $this->invokeMethod($this->configuration, 'matchServiceConfig', [$services, $rpcClient]);
        $this->assertSame('wildcard', $result['host']);
    }

    public function testNoMatchReturnsEmpty(): void
    {
        $rpcClient = new RpcClient(ns: 'user', service: 'UserService', version: '1.0');
        $services = [
            ['ns' => 'order', 'service' => 'OrderService', 'version' => '', 'host' => 'wildcard'],
        ];

        $result = $this->invokeMethod($this->configuration, 'matchServiceConfig', [$services, $rpcClient]);
        $this->assertSame([], $result);
    }

    public function testNsMismatchNoMatch(): void
    {
        $rpcClient = new RpcClient(ns: 'user', service: 'OrderService', version: '');
        $services = [
            ['ns' => 'order', 'service' => 'OrderService', 'version' => '', 'host' => 'matched'],
        ];

        $result = $this->invokeMethod($this->configuration, 'matchServiceConfig', [$services, $rpcClient]);
        $this->assertSame([], $result);
    }

    // --- envOptions 测试 ---

    public function testEnvOptionsWithNs(): void
    {
        $this->setEnv('RPC_ORDER_ORDERSERVICE__HOST', 'env-host');
        $this->setEnv('RPC_ORDER_ORDERSERVICE__PORT', '9999');

        $rpcClient = new RpcClient(ns: 'order', service: 'OrderService');
        $result = $this->invokeMethod($this->configuration, 'envOptions', [$rpcClient]);

        $this->assertSame('env-host', $result['host']);
        $this->assertSame('9999', $result['port']);
    }

    public function testEnvOptionsWithoutNs(): void
    {
        $this->setEnv('RPC_ORDERSERVICE__HOST', 'no-ns-host');

        $rpcClient = new RpcClient(service: 'OrderService');
        $result = $this->invokeMethod($this->configuration, 'envOptions', [$rpcClient]);

        $this->assertSame('no-ns-host', $result['host']);
    }

    public function testEnvOptionsWithSpecialChars(): void
    {
        // ns='App\Services' service='Order.Service' -> prefix RPC_APP_SERVICES_ORDER_SERVICE__
        $this->setEnv('RPC_APP_SERVICES_ORDER_SERVICE__HOST', 'special-host');

        $rpcClient = new RpcClient(ns: 'App\Services', service: 'Order.Service');
        $result = $this->invokeMethod($this->configuration, 'envOptions', [$rpcClient]);

        $this->assertSame('special-host', $result['host']);
    }

    public function testEnvOptionsEmptyWhenNoEnvSet(): void
    {
        $rpcClient = new RpcClient(ns: 'order', service: 'OrderService');
        $result = $this->invokeMethod($this->configuration, 'envOptions', [$rpcClient]);

        $this->assertSame([], $result);
    }

    public function testServiceMismatchNoMatch(): void
    {
        $rpcClient = new RpcClient(ns: 'order', service: 'UserService', version: '');
        $services = [
            ['ns' => 'order', 'service' => 'OrderService', 'version' => '', 'host' => 'matched'],
        ];

        $result = $this->invokeMethod($this->configuration, 'matchServiceConfig', [$services, $rpcClient]);
        $this->assertSame([], $result);
    }

    public function testExactVersionPriorityOverWildcard(): void
    {
        $rpcClient = new RpcClient(ns: 'order', service: 'OrderService', version: '1.0');
        $services = [
            ['ns' => 'order', 'service' => 'OrderService', 'version' => '', 'host' => 'wildcard'],
            ['ns' => 'order', 'service' => 'OrderService', 'version' => '1.0', 'host' => 'exact'],
        ];

        $result = $this->invokeMethod($this->configuration, 'matchServiceConfig', [$services, $rpcClient]);
        $this->assertSame('exact', $result['host']);
    }

    // --- getDefinitions 默认配置测试 ---

    public function testDefaultConfigMerge(): void
    {
        $config = Config::create();
        $this->configuration->setConfig($config);
        $this->configuration->getDefinitions();

        $rpcConfig = $config->get('application.rpc', []);
        $this->assertSame('http', $rpcConfig['default']['protocol']);
        $this->assertSame('jsonrpc', $rpcConfig['default']['serialization']);
        $this->assertSame('localhost', $rpcConfig['default']['host']);
        $this->assertSame(8080, $rpcConfig['default']['port']);
        $this->assertSame('/rpc', $rpcConfig['default']['path']);
    }

    // --- 辅助方法 ---

    private function setEnv(string $key, string $value): void
    {
        $_ENV[$key] = $value;
        $this->envKeys[] = $key;
    }

    private function invokeMethod(object $object, string $methodName, array $params = []): mixed
    {
        $method = new \ReflectionMethod($object, $methodName);

        return $method->invokeArgs($object, $params);
    }
}
