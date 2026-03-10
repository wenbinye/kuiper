<?php

declare(strict_types=1);

namespace examples\serializer;

use kuiper\serializer\attribute\SerializeIgnore;
use kuiper\serializer\attribute\SerializeName;
use kuiper\serializer\Serializer;

/**
 * 产品
 */
class Product
{
    public function __construct(
        public readonly string $name,
        #[SerializeName('product_id')]
        public readonly string $id,
        #[SerializeName('created_at')]
        public readonly \DateTimeImmutable $createdAt,
        #[SerializeIgnore]
        public readonly string $internalCode
    ) {
    }
}

/**
 * 用户
 */
class UserWithPassword
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        #[SerializeIgnore]
        public readonly string $passwordHash,
        #[SerializeIgnore]
        public readonly string $apiSecret
    ) {
    }
}

/**
 * API 响应
 */
class ApiResponse
{
    public function __construct(
        public readonly bool $success,
        public readonly mixed $data,
        #[SerializeName('error_message')]
        public readonly ?string $errorMessage = null,
        #[SerializeIgnore]
        public readonly ?\Exception $exception = null,
        #[SerializeName('request_id')]
        public readonly string $requestId = ''
    ) {
    }
}

/**
 * 属性注解示例
 */
class AttributeExample
{
    public static function run(): void
    {
        $serializer = new Serializer();

        // SerializeName 示例
        $product = new Product(
            name: 'Laptop',
            id: 'PROD-001',
            createdAt: new \DateTimeImmutable('2024-01-15'),
            internalCode: 'INT-SECRET-001'
        );

        $productJson = $serializer->toJson($product, JSON_PRETTY_PRINT);
        echo "SerializeName 示例:\n";
        echo $productJson . "\n";
        // 输出: {"name":"Laptop","product_id":"PROD-001","created_at":"2024-01-15T00:00:00+00:00"}
        // 注意: internalCode 被包含是因为它在构造函数中，但不会被序列化

        // SerializeIgnore 示例
        $user = new UserWithPassword(
            name: 'Alice',
            email: 'alice@example.com',
            passwordHash: 'secret_hash_123',
            apiSecret: 'api_secret_key'
        );

        $userJson = $serializer->toJson($user, JSON_PRETTY_PRINT);
        echo "\nSerializeIgnore 示例:\n";
        echo $userJson . "\n";
        // 输出: {"name":"Alice","email":"alice@example.com"}
        // 注意: passwordHash 和 apiSecret 被排除

        // 组合使用示例
        $response = new ApiResponse(
            success: false,
            data: null,
            errorMessage: 'Invalid input parameters',
            exception: new \RuntimeException('Something went wrong'),
            requestId: 'req-12345'
        );

        $responseJson = $serializer->toJson($response, JSON_PRETTY_PRINT);
        echo "\n组合使用示例:\n";
        echo $responseJson . "\n";
        // 输出包含 error_message 和 request_id，但不包含 exception

        // 反序列化时也会应用 SerializeName
        $inputJson = '{"name":"Phone","product_id":"PROD-002","created_at":"2024-02-01T00:00:00+00:00"}';
        $restoredProduct = $serializer->fromJson($inputJson, Product::class);
        echo "\n反序列化后:\n";
        echo "Name: {$restoredProduct->name}\n";
        echo "ID: {$restoredProduct->id}\n";
        echo "Created At: {$restoredProduct->createdAt->format('Y-m-d')}\n";
    }
}

// 如果直接运行此文件
if (php_sapi_name() === 'cli' && realpath($argv[0] ?? '') === __FILE__) {
    require_once __DIR__ . '/../../vendor/autoload.php';
    AttributeExample::run();
}
