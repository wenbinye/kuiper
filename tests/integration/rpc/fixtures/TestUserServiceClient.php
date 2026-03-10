<?php

declare(strict_types=1);

namespace kuiper\integration\rpc\fixtures;

use kuiper\di\attribute\Component;
use kuiper\rpc\attribute\CircuitBreaker;
use kuiper\rpc\attribute\Retry;
use kuiper\rpc\attribute\RpcClient;

/**
 * 用户服务 RPC 客户端 - 用于测试文档示例
 */
#[RpcClient(
    service: 'user-service',
    version: '1.0',
    endpoint: 'tcp://user-service:8080',
    protocol: 'jsonrpc'
)]
#[Retry]
#[CircuitBreaker]
#[Component]
class TestUserServiceClient implements UserServiceInterface
{
    public function getUser(int $id): ?array
    {
        // 由代理生成实现
        return null;
    }

    public function listUsers(int $page = 1, int $pageSize = 10): array
    {
        // 由代理生成实现
        return [];
    }

    public function createUser(array $data): int
    {
        // 由代理生成实现
        return 0;
    }

    public function updateUser(int $id, array $data): bool
    {
        // 由代理生成实现
        return false;
    }

    public function deleteUser(int $id): bool
    {
        // 由代理生成实现
        return false;
    }
}
