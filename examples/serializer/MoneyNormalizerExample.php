<?php

declare(strict_types=1);

namespace examples\serializer;

use kuiper\reflection\ReflectionTypeInterface;
use kuiper\serializer\NormalizerInterface;
use kuiper\serializer\Serializer;

/**
 * 金额对象
 */
class Money
{
    public function __construct(
        public readonly int $amount,      // 以分为单位
        public readonly string $currency  // ISO 货币代码
    ) {
    }

    public function toString(): string
    {
        $major = intdiv($this->amount, 100);
        $minor = abs($this->amount % 100);

        return sprintf('%s %d.%02d', $this->currency, $major, $minor);
    }
}

/**
 * 价格
 */
class Price
{
    public function __construct(
        public readonly string $productName,
        public readonly Money $price
    ) {
    }
}

/**
 * Money 标准化器
 */
class MoneyNormalizer implements NormalizerInterface
{
    /**
     * 将 Money 对象标准化为数组
     */
    public function normalize(mixed $object): mixed
    {
        if (!$object instanceof Money) {
            throw new \InvalidArgumentException('Expected Money object');
        }

        return [
            'amount' => $object->amount,
            'currency' => $object->currency,
            'formatted' => $object->toString(),
        ];
    }

    /**
     * 将数据反标准化为 Money 对象
     */
    public function denormalize(mixed $data, string|ReflectionTypeInterface $className): mixed
    {
        if (!is_array($data)) {
            throw new \InvalidArgumentException('Expected array data');
        }

        if (!isset($data['amount'], $data['currency'])) {
            throw new \InvalidArgumentException('Missing amount or currency');
        }

        return new Money(
            amount: (int) $data['amount'],
            currency: (string) $data['currency']
        );
    }
}

/**
 * 自定义 Normalizer 示例
 */
class MoneyNormalizerExample
{
    public static function run(): void
    {
        // 创建序列化器并注册自定义标准化器
        $serializer = new Serializer(
            normalizers: [
                Money::class => new MoneyNormalizer(),
            ]
        );

        // 使用
        $price = new Money(1999, 'CNY');
        $product = new Price('Book', $price);

        $json = $serializer->toJson($product, JSON_PRETTY_PRINT);
        echo "自定义 Normalizer 序列化结果:\n";
        echo $json . "\n";
        // 输出: {"productName":"Book","price":{"amount":1999,"currency":"CNY","formatted":"CNY 19.99"}}

        // 反序列化
        $inputJson = '{"productName":"Laptop","price":{"amount":99999,"currency":"USD"}}';
        $restoredProduct = $serializer->fromJson($inputJson, Price::class);
        echo "\n反序列化后的产品:\n";
        echo "Name: {$restoredProduct->productName}\n";
        echo "Price: {$restoredProduct->price->toString()}\n";

        // 多个金额
        $prices = [
            new Price('Item 1', new Money(1000, 'CNY')),
            new Price('Item 2', new Money(2500, 'USD')),
            new Price('Item 3', new Money(500, 'EUR')),
        ];

        $pricesJson = $serializer->toJson($prices, JSON_PRETTY_PRINT);
        echo "\n多个价格序列化:\n";
        echo $pricesJson . "\n";
    }
}

// 如果直接运行此文件
if (php_sapi_name() === 'cli' && realpath($argv[0] ?? '') === __FILE__) {
    require_once __DIR__ . '/../../vendor/autoload.php';
    MoneyNormalizerExample::run();
}
