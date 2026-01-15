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

namespace Tests\kuiper\swoole\pool;

use kuiper\swoole\pool\ConnectionProxyGenerator;
use kuiper\swoole\pool\GeneratedClass;
use kuiper\swoole\pool\PoolFactoryInterface;
use kuiper\swoole\pool\PoolInterface;
use PHPUnit\Framework\TestCase;

class ConnectionProxyGeneratorTest extends TestCase
{
    public function testGenerateCreatesGeneratedClass(): void
    {
        $generator = new ConnectionProxyGenerator();

        // Create a test interface
        $className = TestInterface::class;

        $result = $generator->generate($className);

        $this->assertInstanceOf(GeneratedClass::class, $result);
        $this->assertIsString($result->getClassName());
        $this->assertIsString($result->getCode());
        $this->assertStringContainsString('class ', $result->getCode());
    }

    public function testGenerateForInterface(): void
    {
        $generator = new ConnectionProxyGenerator();
        $className = TestInterface::class;

        $result = $generator->generate($className);

        $code = $result->getCode();

        // Should implement the interface
        $this->assertStringContainsString('implements '.TestInterface::class, $code);
    }

    public function testGenerateForClass(): void
    {
        $generator = new ConnectionProxyGenerator();
        $className = TestClass::class;

        $result = $generator->generate($className);

        $code = $result->getCode();

        // Should extend the class
        $this->assertStringContainsString('extends '.TestClass::class, $code);
    }

    public function testGenerateAddsPoolProperty(): void
    {
        $generator = new ConnectionProxyGenerator();
        $className = TestInterface::class;

        $result = $generator->generate($className);
        $code = $result->getCode();

        $this->assertStringContainsString('private $pool', $code);
    }

    public function testGenerateAddsConstructor(): void
    {
        $generator = new ConnectionProxyGenerator();
        $className = TestInterface::class;

        $result = $generator->generate($className);
        $code = $result->getCode();

        $this->assertStringContainsString('public function __construct('.PoolInterface::class.' $pool)', $code);
        $this->assertStringContainsString('$this->pool = $pool;', $code);
    }

    public function testGenerateAddsDestruct(): void
    {
        $generator = new ConnectionProxyGenerator();
        $className = TestInterface::class;

        $result = $generator->generate($className);
        $code = $result->getCode();

        $this->assertStringContainsString('function __destruct()', $code);
    }

    public function testGenerateAddsCallMethod(): void
    {
        $generator = new ConnectionProxyGenerator();
        $className = TestInterface::class;

        $result = $generator->generate($className);
        $code = $result->getCode();

        $this->assertStringContainsString('public function __call(string $method, array $args)', $code);
        $this->assertStringContainsString('PoolHelper::call', $code);
    }

    public function testGeneratePublicMethods(): void
    {
        $generator = new ConnectionProxyGenerator();
        $className = TestClass::class;

        $result = $generator->generate($className);
        $code = $result->getCode();

        // Should generate proxy methods for all public methods
        $this->assertStringContainsString('function getValue()', $code);
        $this->assertStringContainsString('function setValue(', $code);
        $this->assertStringContainsString('function getName()', $code);
        $this->assertStringContainsString('function process(', $code);
    }

    public function testGenerateVoidMethod(): void
    {
        $generator = new ConnectionProxyGenerator();
        $className = TestClass::class;

        $result = $generator->generate($className);
        $code = $result->getCode();

        // Void methods should not have 'return' statement
        $this->assertMatchesRegularExpression('/function setValue\([^)]*\)[^{]*{[^}]*PoolHelper::call[^}]*\$conn->setValue\([^)]*\);[^}]*}/s', $code);
    }

    public function testGenerateMethodWithParameters(): void
    {
        $generator = new ConnectionProxyGenerator();
        $className = TestClass::class;

        $result = $generator->generate($className);
        $code = $result->getCode();

        // Should generate methods with proper parameters
        $this->assertStringContainsString('function process(string $str, int $num)', $code);
    }

    public function testGenerateMethodWithReturnType(): void
    {
        $generator = new ConnectionProxyGenerator();
        $className = TestClass::class;

        $result = $generator->generate($className);
        $code = $result->getCode();

        // Should preserve return types
        $this->assertStringContainsString('function getValue(): string', $code);
        $this->assertStringContainsString('function process(string $str, int $num): array', $code);
    }

    public function testGenerateMethodWithNullableParameter(): void
    {
        $generator = new ConnectionProxyGenerator();
        $className = TestClass::class;

        $result = $generator->generate($className);
        $code = $result->getCode();

        // Should handle nullable parameters
        $this->assertStringContainsString('?string $null', $code);
    }

    public function testGenerateMethodWithReferenceParameter(): void
    {
        $generator = new ConnectionProxyGenerator();
        $className = TestClass::class;

        $result = $generator->generate($className);
        $code = $result->getCode();

        // Should handle reference parameters
        $this->assertStringContainsString('&$result', $code);
    }

    public function testGenerateMethodWithVariadicParameter(): void
    {
        $generator = new ConnectionProxyGenerator();
        $className = TestClass::class;

        $result = $generator->generate($className);
        $code = $result->getCode();

        // Should handle variadic parameters
        $this->assertStringContainsString('...$items', $code);
    }

    public function testGenerateExcludesStaticMethods(): void
    {
        $generator = new ConnectionProxyGenerator();
        $className = TestClass::class;

        $result = $generator->generate($className);
        $code = $result->getCode();

        // Should not generate proxy for static methods
        $this->assertStringNotContainsString('function staticMethod(', $code);
    }

    public function testGenerateExcludesConstructor(): void
    {
        $generator = new ConnectionProxyGenerator();
        $className = TestClass::class;

        $result = $generator->generate($className);
        $code = $result->getCode();

        // Should not duplicate original constructor
        preg_match_all('/function __construct/', $code, $matches);
        $this->assertCount(1, $matches[0], 'Should only have one __construct method');
    }

    public function testGenerateHandlesInterfaceMethods(): void
    {
        $generator = new ConnectionProxyGenerator();
        $className = TestInterface::class;

        $result = $generator->generate($className);
        $code = $result->getCode();

        // Should generate methods from interface
        $this->assertStringContainsString('function interfaceMethod(', $code);
    }

    public function testGenerateHandlesNamespace(): void
    {
        $generator = new ConnectionProxyGenerator();
        $className = TestNamespacedClass::class;

        $result = $generator->generate($className);

        $this->assertStringContainsString('Tests\\kuiper\\swoole\\pool', $result->getClassName());
    }

    public function testGeneratedCodeIsSyntacticallyValid(): void
    {
        $generator = new ConnectionProxyGenerator();
        $className = TestClass::class;

        $result = $generator->generate($className);

        // Try to eval the generated code
        $result->eval();

        $this->assertTrue(class_exists($result->getClassName(), false));
    }

    public function testCreateReturnsProxyInstance(): void
    {
        $generator = new ConnectionProxyGenerator();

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
        $generator = new ConnectionProxyGenerator();
        $className = TestClass::class;

        $result1 = $generator->generate($className);
        $result2 = $generator->generate($className);

        // Each generation should create a unique class name (due to hash)
        $this->assertNotEquals($result1->getClassName(), $result2->getClassName());
    }

    public function testGeneratePreservesMethodVisibility(): void
    {
        $generator = new ConnectionProxyGenerator();
        $className = TestClass::class;

        $result = $generator->generate($className);
        $code = $result->getCode();

        // Should only generate public methods
        $this->assertStringContainsString('function getValue()', $code); // public
        $this->assertStringNotContainsString('function protectedMethod(', $code); // protected
        $this->assertStringNotContainsString('function privateMethod(', $code); // private
    }

    public function testGeneratedClassNameContainsHash(): void
    {
        $generator = new ConnectionProxyGenerator();
        $className = TestClass::class;

        $result = $generator->generate($className);

        // Class name should contain a hash (32 characters for MD5)
        $this->assertMatchesRegularExpression('/TestClass[a-f0-9]{32}/', $result->getClassName());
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

namespace Tests\kuiper\swoole\pool;

class TestNamespacedClass
{
    public function test(): void
    {
    }
}
