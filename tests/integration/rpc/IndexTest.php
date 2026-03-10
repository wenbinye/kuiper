<?php

declare(strict_types=1);

namespace kuiper\integration\rpc;

use PHPUnit\Framework\TestCase;

/**
 * 验证 RPC 模块文档中代码示例的集成测试
 */
class IndexTest extends TestCase
{
    /**
     * 测试服务接口定义示例
     */
    public function testServiceInterfaceExample(): void
    {
        // 定义服务接口
        $code = <<<'PHP'
<?php
interface UserService
{
    public function getUser(int $id): ?array;
    public function createUser(array $data): int;
}
PHP;
        eval(substr($code, 5));

        $this->assertTrue(interface_exists('UserService'));

        $reflection = new \ReflectionClass('UserService');
        $this->assertTrue($reflection->hasMethod('getUser'));
        $this->assertTrue($reflection->hasMethod('createUser'));
    }

    /**
     * 测试 RpcClient 类存在
     */
    public function testRpcClientClassExists(): void
    {
        $this->assertTrue(class_exists('kuiper\rpc\client\RpcClient'));
    }

    /**
     * 测试 GuzzleHttpTransporter 类存在
     */
    public function testGuzzleHttpTransporterClassExists(): void
    {
        $this->assertTrue(class_exists('kuiper\rpc\transporter\GuzzleHttpTransporter'));
    }

    /**
     * 测试 RpcClient 属性存在
     */
    public function testRpcClientAttributeExists(): void
    {
        $this->assertTrue(class_exists('kuiper\rpc\attribute\RpcClient'));
    }

    /**
     * 测试 InMemoryServiceResolver 类存在
     */
    public function testInMemoryServiceResolverExists(): void
    {
        $this->assertTrue(class_exists('kuiper\rpc\servicediscovery\InMemoryServiceResolver'));
    }
}
