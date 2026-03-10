<?php

declare(strict_types=1);

namespace examples\serializer;

use kuiper\serializer\Serializer;

/**
 * 简单用户类
 */
class User
{
    public function __construct(
        public readonly string $name,
        public readonly int $age,
        public readonly ?string $email = null
    ) {
    }
}

/**
 * 简单对象序列化示例
 */
class UserExample
{
    public static function run(): void
    {
        $serializer = new Serializer();

        // 创建用户对象
        $user = new User('Alice', 30, 'alice@example.com');

        // 标准化为数组
        $array = $serializer->normalize($user);
        echo "标准化为数组:\n";
        print_r($array);

        // 序列化为 JSON
        $json = $serializer->toJson($user);
        echo "\n序列化为 JSON:\n";
        echo $json . "\n";

        // 从 JSON 反序列化
        $json = '{"name":"Bob","age":25,"email":"bob@example.com"}';
        $restored = $serializer->fromJson($json, User::class);
        echo "\n从 JSON 反序列化:\n";
        echo "Name: {$restored->name}, Age: {$restored->age}, Email: {$restored->email}\n";

        // 从数组反标准化
        $data = ['name' => 'Charlie', 'age' => 35];
        $fromArray = $serializer->denormalize($data, User::class);
        echo "\n从数组反标准化:\n";
        echo "Name: {$fromArray->name}, Age: {$fromArray->age}, Email: " . ($fromArray->email ?? 'null') . "\n";
    }
}

// 如果直接运行此文件
if (php_sapi_name() === 'cli' && realpath($argv[0] ?? '') === __FILE__) {
    require_once __DIR__ . '/../../vendor/autoload.php';
    UserExample::run();
}
