<?php

declare(strict_types=1);

namespace examples\serializer;

use kuiper\serializer\Serializer;

/**
 * 订单状态枚举
 */
enum OrderStatus: string
{
    case PENDING = 'pending';
    case PAID = 'paid';
    case SHIPPED = 'shipped';
    case COMPLETED = 'completed';
}

/**
 * 订单项
 */
class OrderItem
{
    public function __construct(
        public readonly string $productId,
        public readonly string $productName,
        public readonly int $quantity,
        public readonly float $unitPrice
    ) {
    }

    public function getTotal(): float
    {
        return $this->quantity * $this->unitPrice;
    }
}

/**
 * 地址
 */
class Address
{
    public function __construct(
        public readonly string $city,
        public readonly string $street,
        public readonly string $zipCode
    ) {
    }
}

/**
 * 订单
 */
class Order
{
    /**
     * @param OrderItem[] $items
     */
    public function __construct(
        public readonly string $id,
        public readonly \DateTimeImmutable $createdAt,
        public readonly OrderStatus $status,
        public readonly Address $shippingAddress,
        public readonly array $items
    ) {
    }

    public function getTotalAmount(): float
    {
        $total = 0.0;
        foreach ($this->items as $item) {
            $total += $item->getTotal();
        }

        return $total;
    }
}

/**
 * 嵌套对象序列化示例
 */
class OrderExample
{
    public static function run(): void
    {
        $serializer = new Serializer();

        // 创建订单
        $order = new Order(
            id: 'ORD-001',
            createdAt: new \DateTimeImmutable('2024-01-15 10:30:00'),
            status: OrderStatus::PENDING,
            shippingAddress: new Address(
                city: 'Beijing',
                street: 'Tech Street 123',
                zipCode: '100000'
            ),
            items: [
                new OrderItem('PROD-1', 'Laptop', 1, 999.99),
                new OrderItem('PROD-2', 'Mouse', 2, 29.99),
            ]
        );

        // 序列化为 JSON
        $json = $serializer->toJson($order, JSON_PRETTY_PRINT);
        echo "订单序列化结果:\n";
        echo $json . "\n";

        // 反序列化
        $restoredOrder = $serializer->fromJson($json, Order::class);
        echo "\n反序列化后的订单:\n";
        echo "ID: {$restoredOrder->id}\n";
        echo "Status: {$restoredOrder->status->value}\n";
        echo "Created At: {$restoredOrder->createdAt->format('Y-m-d H:i:s')}\n";
        echo "Shipping City: {$restoredOrder->shippingAddress->city}\n";
        echo "Total Amount: {$order->getTotalAmount()}\n";
    }
}

// 如果直接运行此文件
if (php_sapi_name() === 'cli' && realpath($argv[0] ?? '') === __FILE__) {
    require_once __DIR__ . '/../../vendor/autoload.php';
    OrderExample::run();
}
