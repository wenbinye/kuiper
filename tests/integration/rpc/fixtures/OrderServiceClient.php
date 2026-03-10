<?php

declare(strict_types=1);

namespace kuiper\integration\rpc\fixtures;

use kuiper\di\attribute\Component;
use kuiper\rpc\attribute\CircuitBreaker;
use kuiper\rpc\attribute\Retry;
use kuiper\rpc\attribute\RpcClient;

/**
 * 订单服务 RPC 客户端 - 用于测试文档示例
 */
#[RpcClient(
    service: 'order-service',
    version: '2.0',
    ns: 'Order',
    endpoint: 'tcp://order-service:8080'
)]
#[Retry(maxRetries: 3)]
#[CircuitBreaker]
#[Component]
class OrderServiceClient
{
    public function createOrder(int $userId, array $items): array
    {
        // 创建订单 - 由代理生成实现
        return [];
    }

    public function getOrder(int $orderId): ?array
    {
        // 查询订单 - 由代理生成实现
        return null;
    }

    public function cancelOrder(int $orderId): bool
    {
        // 取消订单 - 由代理生成实现
        return false;
    }

    /**
     * @return array[]
     */
    public function listOrders(int $userId, ?string $status = null): array
    {
        // 查询订单列表 - 由代理生成实现
        return [];
    }
}
