<?php

declare(strict_types=1);

namespace kuiper\rpc\client\tests\fixtures;

use kuiper\rpc\attribute\RpcClient;

#[RpcClient(service: 'OrderService', ns: 'App\\Services', version: '1.0')]
interface OrderServiceInterface
{
    /**
     * @return array<string, mixed>
     */
    public function getOrder(string $orderId): array;

    public function createOrder(CreateOrder $data): int;
}
