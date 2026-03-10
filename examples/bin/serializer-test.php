#!/usr/bin/env php
<?php

declare(strict_types=1);

use Composer\Autoload\ClassLoader;
use kuiper\di\ContainerBuilder;
use kuiper\helper\Config;
use kuiper\reflection\ReflectionDocBlockFactory;
use kuiper\reflection\resolution\UseStatementCache;
use kuiper\serializer\SerializerInterface;
use kuiper\serializer\attribute\SerializeName;
use kuiper\serializer\attribute\SerializeIgnore;
use kuiper\cache\ArrayCache;
use Psr\Container\ContainerInterface;

$classLoader = require_once dirname(__DIR__).'/vendor/autoload.php';

// 创建容器
$container = createContainer($classLoader);

// 运行测试
runSerializerTests($container);

/**
 * 创建应用容器
 */
function createContainer(ClassLoader $classLoader): ContainerInterface
{
    $config = Config::create([
        'application' => [
            'name' => 'serializer-test',
            'serializer' => [
                // 使用 Kuiper 序列化器
                'type' => 'kuiper',
                'security' => [
                    'strict_mode' => false, // 测试时禁用严格模式
                ],
            ],
        ],
    ]);

    $builder = new ContainerBuilder($classLoader, $config);
    $builder->addConfiguration(new \kuiper\logger\LoggerConfiguration());
    $builder->addConfiguration(new \kuiper\serializer\SerializerConfiguration());

    return $builder->build();
}

/**
 * 运行序列化测试
 */
function runSerializerTests(ContainerInterface $container): void
{
    echo "======================================\n";
    echo "   Kuiper Serializer 模块测试脚本\n";
    echo "======================================\n\n";

    // 测试 1: 通过容器获取 Serializer
    testGetSerializerFromContainer($container);

    // 测试 2: 测试基本数据类型的序列化和反序列化
    testBasicTypesSerialization($container);

    // 测试 3: 测试复杂对象的序列化和反序列化
    testObjectSerialization($container);

    // 测试 4: 测试数组的序列化和反序列化
    testArraySerialization($container);

    // 测试 5: 测试自定义序列化规则
    testCustomSerializationRules($container);

    // 测试 6: 测试嵌套对象的序列化
    testNestedObjectSerialization($container);

    // 测试 7: 测试 DateTime 序列化
    testDateTimeSerialization($container);

    echo "\n======================================\n";
    echo "✅ 所有测试完成！\n";
    echo "======================================\n";
}

/**
 * 测试通过容器获取 Serializer
 */
function testGetSerializerFromContainer(ContainerInterface $container): void
{
    echo "【测试 1】通过容器获取 Serializer\n";
    echo str_repeat('-', 40)."\n";

    $serializer = $container->get(SerializerInterface::class);
    if ($serializer instanceof SerializerInterface) {
        echo "✓ 成功通过容器获取 Serializer 实例\n";
    } else {
        echo "✗ 获取 Serializer 失败\n";
    }

    echo "\n";
}

/**
 * 测试基本数据类型的序列化和反序列化
 */
function testBasicTypesSerialization(ContainerInterface $container): void
{
    echo "【测试 2】测试基本数据类型序列化\n";
    echo str_repeat('-', 40)."\n";

    $serializer = $container->get(SerializerInterface::class);

    // 字符串
    $str = "Hello, Serializer!";
    $strJson = $serializer->toJson($str);
    $strBack = $serializer->fromJson($strJson, 'string');
    echo "字符串序列化: {$str} -> {$strJson} -> {$strBack}\n";

    // 数字
    $num = 12345;
    $numJson = $serializer->toJson($num);
    $numBack = $serializer->fromJson($numJson, 'int');
    echo "数字序列化: {$num} -> {$numJson} -> {$numBack}\n";

    // 布尔值
    $bool = true;
    $boolJson = $serializer->toJson($bool);
    $boolBack = $serializer->fromJson($boolJson, 'bool');
    echo "布尔值序列化: {$bool} -> {$boolJson} -> {$boolBack}\n";

    // 浮点数
    $float = 123.45;
    $floatJson = $serializer->toJson($float);
    $floatBack = $serializer->fromJson($floatJson, 'float');
    echo "浮点数序列化: {$float} -> {$floatJson} -> {$floatBack}\n";

    echo "\n";
}

/**
 * 测试复杂对象的序列化和反序列化
 */
function testObjectSerialization(ContainerInterface $container): void
{
    echo "【测试 3】测试复杂对象序列化\n";
    echo str_repeat('-', 40)."\n";

    $serializer = $container->get(SerializerInterface::class);

    // 创建一个测试对象
    $user = new User('John Doe', 30, 'john@example.com');

    // 序列化对象
    $json = $serializer->toJson($user);
    echo "对象序列化结果:\n{$json}\n";

    // 反序列化对象
    $restoredUser = $serializer->fromJson($json, User::class);

    echo "反序列化结果:\n";
    echo "  姓名: {$restoredUser->getName()}\n";
    echo "  年龄: {$restoredUser->getAge()}\n";
    echo "  邮箱: {$restoredUser->getEmail()}\n";

    echo "\n";
}

/**
 * 测试数组的序列化和反序列化
 */
function testArraySerialization(ContainerInterface $container): void
{
    echo "【测试 4】测试数组序列化\n";
    echo str_repeat('-', 40)."\n";

    $serializer = $container->get(SerializerInterface::class);

    // 测试简单数组
    $simpleArray = [1, 2, 3, 4, 5];
    $simpleJson = $serializer->toJson($simpleArray);
    $simpleRestored = $serializer->fromJson($simpleJson, 'array');
    echo "简单数组序列化: ";
    echo implode(', ', $simpleArray) . " -> " . $simpleJson . " -> " . implode(', ', $simpleRestored) . "\n";

    // 测试关联数组
    $assocArray = ['name' => 'Alice', 'age' => 25, 'city' => 'Beijing'];
    $assocJson = $serializer->toJson($assocArray);
    $assocRestored = $serializer->fromJson($assocJson, 'array');
    echo "关联数组序列化:\n";
    echo "  原始: " . print_r($assocArray, true);
    echo "  JSON: " . $assocJson . "\n";
    echo "  恢复: " . print_r($assocRestored, true);

    echo "\n";
}

/**
 * 测试自定义序列化规则
 */
function testCustomSerializationRules(ContainerInterface $container): void
{
    echo "【测试 5】测试自定义序列化规则\n";
    echo str_repeat('-', 40)."\n";

    $serializer = $container->get(SerializerInterface::class);

    // 创建带有自定义序列化规则的对象
    $product = new Product(123, 'Laptop', 1299.99, 'laptop-secret-password');

    // 序列化对象
    $json = $serializer->toJson($product);
    echo "带自定义规则的对象序列化结果:\n{$json}\n";

    // 反序列化对象
    $restoredProduct = $serializer->fromJson($json, Product::class);

    echo "反序列化结果:\n";
    echo "  ID: {$restoredProduct->getId()}\n";
    echo "  名称: {$restoredProduct->getName()}\n";
    echo "  价格: {$restoredProduct->getPrice()}\n";
    echo "  密码: " . ($restoredProduct->getPassword() ?? '已忽略') . "\n";

    echo "\n";
}

/**
 * 测试嵌套对象的序列化
 */
function testNestedObjectSerialization(ContainerInterface $container): void
{
    echo "【测试 6】测试嵌套对象序列化\n";
    echo str_repeat('-', 40)."\n";

    $serializer = $container->get(SerializerInterface::class);

    // 创建嵌套对象
    $address = new Address('中国', '北京市', '朝阳区', '建国路1号');
    $userWithAddress = new UserWithAddress('Jane Smith', 28, 'jane@example.com', $address);

    // 序列化嵌套对象
    $json = $serializer->toJson($userWithAddress);
    echo "嵌套对象序列化结果:\n{$json}\n";

    // 反序列化嵌套对象
    $restoredUserWithAddress = $serializer->fromJson($json, UserWithAddress::class);

    echo "反序列化结果:\n";
    echo "  姓名: {$restoredUserWithAddress->getName()}\n";
    echo "  年龄: {$restoredUserWithAddress->getAge()}\n";
    echo "  邮箱: {$restoredUserWithAddress->getEmail()}\n";
    echo "  地址: {$restoredUserWithAddress->getAddress()->getCountry()}, {$restoredUserWithAddress->getAddress()->getCity()}\n";

    echo "\n";
}

/**
 * 测试 DateTime 序列化
 */
function testDateTimeSerialization(ContainerInterface $container): void
{
    echo "【测试 7】测试 DateTime 序列化\n";
    echo str_repeat('-', 40)."\n";

    $serializer = $container->get(SerializerInterface::class);

    // 创建 DateTime 对象
    $dateTime = new DateTime('2026-03-06 10:30:00');

    // 序列化 DateTime
    $json = $serializer->toJson($dateTime);
    echo "DateTime 序列化: {$dateTime->format('Y-m-d H:i:s')} -> {$json}\n";

    // 反序列化 DateTime
    $restoredDateTime = $serializer->fromJson($json, DateTime::class);
    echo "DateTime 反序列化: {$json} -> {$restoredDateTime->format('Y-m-d H:i:s')}\n";

    echo "\n";
}

/**
 * 用户实体类
 */
class User
{
    private string $name;
    private int $age;
    private string $email;

    public function __construct(string $name, int $age, string $email)
    {
        $this->name = $name;
        $this->age = $age;
        $this->email = $email;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getAge(): int
    {
        return $this->age;
    }

    public function getEmail(): string
    {
        return $this->email;
    }
}

/**
 * 产品实体类 - 使用自定义序列化规则
 */
class Product
{
    private int $id;
    private string $name;
    private float $price;
    private string $password;

    #[SerializeName('product_id')]
    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getPrice(): float
    {
        return $this->price;
    }

    public function setPrice(float $price): void
    {
        $this->price = $price;
    }

    #[SerializeIgnore]
    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): void
    {
        $this->password = $password;
    }

    public function __construct(int $id, string $name, float $price, string $password)
    {
        $this->id = $id;
        $this->name = $name;
        $this->price = $price;
        $this->password = $password;
    }
}

/**
 * 地址实体类
 */
class Address
{
    private string $country;
    private string $city;
    private string $district;
    private string $street;

    public function __construct(string $country, string $city, string $district, string $street)
    {
        $this->country = $country;
        $this->city = $city;
        $this->district = $district;
        $this->street = $street;
    }

    public function getCountry(): string
    {
        return $this->country;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function getDistrict(): string
    {
        return $this->district;
    }

    public function getStreet(): string
    {
        return $this->street;
    }
}

/**
 * 带地址的用户实体类
 */
class UserWithAddress
{
    private string $name;
    private int $age;
    private string $email;
    private Address $address;

    public function __construct(string $name, int $age, string $email, Address $address)
    {
        $this->name = $name;
        $this->age = $age;
        $this->email = $email;
        $this->address = $address;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getAge(): int
    {
        return $this->age;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getAddress(): Address
    {
        return $this->address;
    }
}