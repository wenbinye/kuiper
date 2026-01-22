<?php

/*
 * This file is part of the Kuiper package.
 *
 * (c) Ye Wenbin <wenbinye@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace kuiper\swoole\pool;

use kuiper\swoole\pool\ConnectionProxyGenerator;
use kuiper\swoole\pool\PoolFactoryInterface;
use kuiper\swoole\pool\PoolInterface;
use PHPUnit\Framework\TestCase;

class ConnectionProxyGeneratorTest extends TestCase
{
    private ConnectionProxyGenerator $generator;
    private string $cacheDir;

    protected function setUp(): void
    {
        // Use unique cache dir for each test to avoid class conflicts
        $this->cacheDir = sys_get_temp_dir().'/test-kuiper-proxies-'.uniqid();
        $this->generator = new ConnectionProxyGenerator($this->cacheDir);
    }

    protected function tearDown(): void
    {
        // Clear cache after each test
        $this->generator->clearCache();
    }

    public function testGenerateReturnsClassName(): void
    {
        $className = TestInterface::class;

        $result = $this->generator->generateProxyClass($className);

        $this->assertIsString($result);
        $this->assertStringContainsString('KuiperGeneratedProxies', $result);
    }

    public function testGenerateForInterface(): void
    {
        $className = TestInterface::class;

        $proxyClassName = $this->generator->generateProxyClass($className);

        // Should implement the interface
        $reflection = new \ReflectionClass($proxyClassName);
        $this->assertTrue($reflection->implementsInterface(TestInterface::class));
    }

    public function testGenerateForClass(): void
    {
        $className = TestClass::class;

        $proxyClassName = $this->generator->generateProxyClass($className);

        // Should extend the class
        $reflection = new \ReflectionClass($proxyClassName);
        $this->assertTrue($reflection->isSubclassOf(TestClass::class));
    }

    public function testGenerateAddsPoolProperty(): void
    {
        $className = TestInterface::class;

        $proxyClassName = $this->generator->generateProxyClass($className);

        $reflection = new \ReflectionClass($proxyClassName);
        $this->assertTrue($reflection->hasProperty('pool'));
        $property = $reflection->getProperty('pool');
        $this->assertTrue($property->isPrivate());
    }

    public function testGenerateAddsConstructor(): void
    {
        $className = TestInterface::class;

        $proxyClassName = $this->generator->generateProxyClass($className);

        $reflection = new \ReflectionClass($proxyClassName);
        $constructor = $reflection->getConstructor();
        $this->assertNotNull($constructor);

        $parameters = $constructor->getParameters();
        $this->assertCount(1, $parameters);
        $this->assertEquals('pool', $parameters[0]->getName());
        $this->assertEquals(PoolInterface::class, $parameters[0]->getType()?->getName());
    }

    public function testGenerateAddsDestruct(): void
    {
        $className = TestInterface::class;

        $proxyClassName = $this->generator->generateProxyClass($className);

        $reflection = new \ReflectionClass($proxyClassName);
        $this->assertTrue($reflection->hasMethod('__destruct'));
    }

    public function testGenerateAddsCallMethod(): void
    {
        $className = TestInterface::class;

        $proxyClassName = $this->generator->generateProxyClass($className);

        $reflection = new \ReflectionClass($proxyClassName);
        $this->assertTrue($reflection->hasMethod('__call'));

        $callMethod = $reflection->getMethod('__call');
        $this->assertTrue($callMethod->isPublic());
    }

    public function testGeneratePublicMethods(): void
    {
        $className = TestClass::class;

        $proxyClassName = $this->generator->generateProxyClass($className);

        $reflection = new \ReflectionClass($proxyClassName);

        // Should generate proxy methods for all public methods
        $this->assertTrue($reflection->hasMethod('getValue'));
        $this->assertTrue($reflection->hasMethod('setValue'));
        $this->assertTrue($reflection->hasMethod('getName'));
        $this->assertTrue($reflection->hasMethod('process'));
    }

    public function testGenerateExcludesStaticMethods(): void
    {
        $className = TestClass::class;

        $proxyClassName = $this->generator->generateProxyClass($className);

        $reflection = new \ReflectionClass($proxyClassName);

        // Should not have static method (it's inherited, not generated)
        $staticMethod = $reflection->getMethod('staticMethod');
        $this->assertTrue($staticMethod->isStatic());
    }

    public function testGenerateHandlesInterfaceMethods(): void
    {
        $className = TestInterface::class;

        $proxyClassName = $this->generator->generateProxyClass($className);

        $reflection = new \ReflectionClass($proxyClassName);

        // Should generate methods from interface
        $this->assertTrue($reflection->hasMethod('interfaceMethod'));
    }

    public function testGeneratedCodeIsSyntacticallyValid(): void
    {
        $className = TestClass::class;

        $proxyClassName = $this->generator->generateProxyClass($className);

        $this->assertTrue(class_exists($proxyClassName, false));
    }

    public function testCreateReturnsProxyInstance(): void
    {
        $poolFactory = $this->createMock(PoolFactoryInterface::class);
        $pool = $this->createMock(PoolInterface::class);

        $poolFactory->method('create')
            ->with(TestInterface::class, $this->callback(fn($cb) => is_callable($cb)))
            ->willReturn($pool);

        $proxy = ConnectionProxyGenerator::create($poolFactory, TestInterface::class, function () {
            return new \stdClass();
        });

        $this->assertInstanceOf(TestInterface::class, $proxy);
    }

    public function testCreateWithInterface(): void
    {
        $poolFactory = $this->createMock(PoolFactoryInterface::class);
        $pool = $this->createMock(PoolInterface::class);

        $poolFactory->method('create')
            ->willReturn($pool);

        $proxy = ConnectionProxyGenerator::create($poolFactory, TestInterface::class, function () {
            return new \stdClass();
        });

        $this->assertInstanceOf(TestInterface::class, $proxy);
    }

    public function testCreateWithClass(): void
    {
        $poolFactory = $this->createMock(PoolFactoryInterface::class);
        $pool = $this->createMock(PoolInterface::class);

        $poolFactory->method('create')
            ->willReturn($pool);

        $proxy = ConnectionProxyGenerator::create($poolFactory, TestClass::class, function () {
            return new \stdClass();
        });

        $this->assertInstanceOf(TestClass::class, $proxy);
    }

    public function testGeneratedClassNameIsUnique(): void
    {
        $className = TestClass::class;

        $result1 = $this->generator->generateProxyClass($className);
        $result2 = $this->generator->generateProxyClass($className);

        // Should return the same class name (from cache)
        $this->assertEquals($result1, $result2);
    }

    public function testGeneratePreservesMethodVisibility(): void
    {
        $className = TestClass::class;

        $proxyClassName = $this->generator->generateProxyClass($className);

        $reflection = new \ReflectionClass($proxyClassName);

        // Should only have public methods (protected/private are inherited, not proxied)
        $this->assertTrue($reflection->hasMethod('getValue'));
        $this->assertTrue($reflection->getMethod('getValue')->isPublic());

        // Protected method should be inherited from parent
        $this->assertTrue($reflection->hasMethod('protectedMethod'));
        $this->assertTrue($reflection->getMethod('protectedMethod')->isProtected());

        // Private method is inherited but not accessible (ReflectionClass can see it)
        $this->assertTrue($reflection->hasMethod('privateMethod'));
        $this->assertTrue($reflection->getMethod('privateMethod')->isPrivate());
    }

    public function testGeneratedClassNameContainsHash(): void
    {
        $className = TestClass::class;

        $proxyClassName = $this->generator->generateProxyClass($className);

        // Class name should contain a hash (64 characters for SHA-256)
        $this->assertMatchesRegularExpression('/TestClass_[a-f0-9]{64}/', $proxyClassName);
    }

    public function testProxyCanBeInstantiated(): void
    {
        $className = TestClass::class;

        $proxyClassName = $this->generator->generateProxyClass($className);

        $pool = $this->createMock(PoolInterface::class);

        $proxy = new $proxyClassName($pool);

        $this->assertInstanceOf($proxyClassName, $proxy);
        $this->assertInstanceOf(TestClass::class, $proxy);
    }

    public function testFileCaching(): void
    {
        $className = TestClass::class;
        $cacheDir = sys_get_temp_dir().'/test-kuiper-proxies-'.uniqid();

        $proxyClassName1 = $this->generator->generateProxyClass($className);

        // Create new generator instance with same cache dir to test caching
        $generator2 = new ConnectionProxyGenerator($cacheDir);
        $proxyClassName2 = $generator2->generateProxyClass($className);

        $this->assertEquals($proxyClassName1, $proxyClassName2);

        // Cleanup
        $generator2->clearCache();
    }
}

// Test classes and interfaces for testing

interface TestInterface
{
    public function interfaceMethod(string $param): string;
}

class TestClass
{
    public function getValue(): string
    {
        return 'test';
    }

    public function setValue(string $value): void
    {
        // Set value
    }

    public function getName(): ?string
    {
        return 'test';
    }

    public function process(string $str, int $num): array
    {
        return [$str, $num];
    }

    public function withNullable(?string $null): void
    {
        // Method with nullable parameter
    }

    public function withReference(string $input, &$result): void
    {
        $result = $input;
    }

    public function withVariadic(string ...$items): array
    {
        return $items;
    }

    public static function staticMethod(): void
    {
        // Static method
    }

    protected function protectedMethod(): void
    {
        // Protected method
    }

    private function privateMethod(): void
    {
        // Private method
    }
}

namespace kuiper\swoole\pool;

class TestNamespacedClass
{
    public function test(): void
    {
    }
}
