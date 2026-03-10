<?php

declare(strict_types=1);

namespace kuiper\integration\rpc\fixtures;

/**
 * 用户服务接口 - 用于测试 RPC 客户端文档示例
 */
interface UserServiceInterface
{
    public function getUser(int $id): ?array;

    /**
     * @return array[]
     */
    public function listUsers(int $page = 1, int $pageSize = 10): array;

    public function createUser(array $data): int;

    public function updateUser(int $id, array $data): bool;

    public function deleteUser(int $id): bool;
}
