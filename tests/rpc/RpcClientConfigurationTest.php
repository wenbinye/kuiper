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

    protected function setUp(): void
    {
        $this->configuration = new RpcClientConfiguration();
        $this->configuration->setConfig(Config::create());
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
        $_ENV['RPC_ORDER_ORDERSERVICE__HOST'] = 'env-host';
        $_ENV['RPC_ORDER_ORDERSERVICE__PORT'] = '9999';

        $rpcClient = new RpcClient(ns: 'order', service: 'OrderService');
        $result = $this->invokeMethod($this->configuration, 'envOptions', [$rpcClient]);

        $this->assertSame('env-host', $result['host']);
        $this->assertSame('9999', $result['port']);

        unset($_ENV['RPC_ORDER_ORDERSERVICE__HOST'], $_ENV['RPC_ORDER_ORDERSERVICE__PORT']);
    }

    public function testEnvOptionsWithoutNs(): void
    {
        $_ENV['RPC_ORDERSERVICE__HOST'] = 'no-ns-host';

        $rpcClient = new RpcClient(service: 'OrderService');
        $result = $this->invokeMethod($this->configuration, 'envOptions', [$rpcClient]);

        $this->assertSame('no-ns-host', $result['host']);

        unset($_ENV['RPC_ORDERSERVICE__HOST']);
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

    private function invokeMethod(object $object, string $methodName, array $params = []): mixed
    {
        $method = new \ReflectionMethod($object, $methodName);

        return $method->invokeArgs($object, $params);
    }
}
