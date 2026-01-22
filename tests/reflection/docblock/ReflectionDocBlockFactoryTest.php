<?php

declare(strict_types=1);

namespace tests\kuiper\reflection\docblock;

use kuiper\reflection\ReflectionDocBlockFactory;
use kuiper\reflection\ReflectionDocBlockFactoryInterface;
use kuiper\reflection\ReflectionMethodDocBlockInterface;
use kuiper\reflection\ReflectionPropertyDocBlockInterface;
use PHPUnit\Framework\TestCase;

class ReflectionDocBlockFactoryTest extends TestCase
{
    private ReflectionDocBlockFactoryInterface $factory;

    protected function setUp(): void
    {
        $this->factory = ReflectionDocBlockFactory::createInstance();
        $this->factory->clearCache();
    }

    protected function tearDown(): void
    {
        $this->factory->clearCache();
    }

    public function testCreateInstance(): void
    {
        $factory = ReflectionDocBlockFactory::createInstance();

        $this->assertInstanceOf(ReflectionDocBlockFactory::class, $factory);
        $this->assertInstanceOf(ReflectionDocBlockFactoryInterface::class, $factory);
    }

    public function testGetInstanceReturnsSingleton(): void
    {
        $instance1 = ReflectionDocBlockFactory::getInstance();
        $instance2 = ReflectionDocBlockFactory::getInstance();

        $this->assertSame($instance1, $instance2);
    }

    public function testCreatePropertyDocBlockWithType(): void
    {
        $class = new \ReflectionClass(ReflectionDocBlockFactoryTestFixture::class);
        $property = $class->getProperty('typedProperty');

        $docBlock = $this->factory->createPropertyDocBlock($property);

        $this->assertInstanceOf(ReflectionPropertyDocBlockInterface::class, $docBlock);
        $this->assertEquals($property, $docBlock->getProperty());
        $this->assertEquals('string', $docBlock->getType()->getName());
    }

    public function testCreatePropertyDocBlockFromVarAnnotation(): void
    {
        $class = new \ReflectionClass(ReflectionDocBlockFactoryTestFixture::class);
        $property = $class->getProperty('untypedProperty');

        $docBlock = $this->factory->createPropertyDocBlock($property);

        $this->assertInstanceOf(ReflectionPropertyDocBlockInterface::class, $docBlock);
        $this->assertEquals('int', $docBlock->getType()->getName());
    }

    public function testCreateMethodDocBlock(): void
    {
        $class = new \ReflectionClass(ReflectionDocBlockFactoryTestFixture::class);
        $method = $class->getMethod('typedMethod');

        $docBlock = $this->factory->createMethodDocBlock($method);

        $this->assertInstanceOf(ReflectionMethodDocBlockInterface::class, $docBlock);
        $this->assertEquals($method, $docBlock->getMethod());
    }

    public function testCreateMethodDocBlockWithParameters(): void
    {
        $class = new \ReflectionClass(ReflectionDocBlockFactoryTestFixture::class);
        $method = $class->getMethod('methodWithParameters');

        $docBlock = $this->factory->createMethodDocBlock($method);

        $paramTypes = $docBlock->getParameterTypes();
        $this->assertArrayHasKey('stringParam', $paramTypes);
        $this->assertArrayHasKey('intParam', $paramTypes);
        $this->assertEquals('string', $paramTypes['stringParam']->getName());
        $this->assertEquals('int', $paramTypes['intParam']->getName());
    }

    public function testCreateMethodDocBlockWithReturnAnnotation(): void
    {
        $class = new \ReflectionClass(ReflectionDocBlockFactoryTestFixture::class);
        $method = $class->getMethod('methodWithDocBlockReturn');

        $docBlock = $this->factory->createMethodDocBlock($method);

        // 当 PHP 没有返回类型时，从 PHPDoc @return 读取
        // array 类型会被解析为数组类型 (mixed[])
        $returnType = $docBlock->getReturnType();
        $this->assertTrue($returnType->isArray());
    }

    public function testInheritDocFromParent(): void
    {
        $class = new \ReflectionClass(ReflectionDocBlockFactoryChildFixture::class);
        $method = $class->getMethod('inheritedMethod');

        $docBlock = $this->factory->createMethodDocBlock($method);

        $this->assertEquals('string', $docBlock->getReturnType()->getName());
    }

    public function testInheritDocFromInterface(): void
    {
        $class = new \ReflectionClass(ReflectionDocBlockFactoryTestFixture::class);
        $method = $class->getMethod('interfaceMethod');

        $docBlock = $this->factory->createMethodDocBlock($method);

        $this->assertEquals('void', $docBlock->getReturnType()->getName());
    }

    public function testNullableTypeFromAnnotation(): void
    {
        $class = new \ReflectionClass(ReflectionDocBlockFactoryTestFixture::class);
        $property = $class->getProperty('nullableProperty');

        $docBlock = $this->factory->createPropertyDocBlock($property);

        $this->assertTrue($docBlock->getType()->allowsNull());
    }

    public function testUnionTypeFromAnnotation(): void
    {
        $class = new \ReflectionClass(ReflectionDocBlockFactoryTestFixture::class);
        $property = $class->getProperty('unionTypeProperty');

        $docBlock = $this->factory->createPropertyDocBlock($property);

        $this->assertTrue($docBlock->getType()->isComposite());
    }

    public function testCacheWithLRUMode(): void
    {
        $this->factory->setCacheMaxSize(100);

        $class = new \ReflectionClass(ReflectionDocBlockFactoryTestFixture::class);
        $property = $class->getProperty('typedProperty');

        $docBlock1 = $this->factory->createPropertyDocBlock($property);
        $docBlock2 = $this->factory->createPropertyDocBlock($property);

        // LRU 缓存应该返回相同的实例
        $this->assertSame($docBlock1, $docBlock2);
    }

    public function testCacheWithInfiniteMode(): void
    {
        $this->factory->setCacheMaxSize(null);

        $class = new \ReflectionClass(ReflectionDocBlockFactoryTestFixture::class);
        $property = $class->getProperty('typedProperty');

        $docBlock1 = $this->factory->createPropertyDocBlock($property);
        $docBlock2 = $this->factory->createPropertyDocBlock($property);

        // 无限缓存应该返回相同的实例
        $this->assertSame($docBlock1, $docBlock2);
    }

    public function testClearCache(): void
    {
        $this->factory->setCacheMaxSize(100);

        $class = new \ReflectionClass(ReflectionDocBlockFactoryTestFixture::class);
        $property = $class->getProperty('typedProperty');

        $docBlock1 = $this->factory->createPropertyDocBlock($property);

        $this->factory->clearCache();

        $docBlock2 = $this->factory->createPropertyDocBlock($property);

        // 清除缓存后应该返回不同的实例
        $this->assertNotSame($docBlock1, $docBlock2);
    }

    public function testGetCacheStatsWithLRU(): void
    {
        $this->factory->setCacheMaxSize(100);
        $this->factory->clearCache();

        $class = new \ReflectionClass(ReflectionDocBlockFactoryTestFixture::class);
        $property = $class->getProperty('typedProperty');
        $this->factory->createPropertyDocBlock($property);

        $stats = $this->factory->getCacheStats();

        $this->assertEquals('lru', $stats['mode']);
        $this->assertEquals(100, $stats['max_size']);
        $this->assertGreaterThan(0, $stats['size']);
    }

    public function testGetCacheStatsWithInfinite(): void
    {
        $this->factory->setCacheMaxSize(null);
        $this->factory->clearCache();

        $class = new \ReflectionClass(ReflectionDocBlockFactoryTestFixture::class);
        $property = $class->getProperty('typedProperty');
        $this->factory->createPropertyDocBlock($property);

        $stats = $this->factory->getCacheStats();

        $this->assertEquals('infinite', $stats['mode']);
        $this->assertNull($stats['max_size']);
        $this->assertGreaterThan(0, $stats['size']);
    }

    public function testSelfTypeResolution(): void
    {
        $class = new \ReflectionClass(ReflectionDocBlockFactoryTestFixture::class);
        $property = $class->getProperty('selfTypeProperty');

        $docBlock = $this->factory->createPropertyDocBlock($property);

        $this->assertEquals(ReflectionDocBlockFactoryTestFixture::class, $docBlock->getType()->getName());
    }
}

/**
 * Test fixture class
 */
class ReflectionDocBlockFactoryTestFixture implements ReflectionDocBlockFactoryTestInterface
{
    private string $typedProperty;

    /**
     * @var int
     */
    private $untypedProperty;

    /**
     * @var string|null
     */
    private $nullableProperty;

    /**
     * @var string|int
     */
    private $unionTypeProperty;

    /**
     * @var self
     */
    private $selfTypeProperty;

    public function typedMethod(string $param): void
    {
    }

    /**
     * @param string $stringParam
     * @param int $intParam
     * @return array
     */
    public function methodWithParameters($stringParam, $intParam)
    {
    }

    /**
     * @return array
     */
    public function methodWithReturnAnnotation(): array
    {
        return [];
    }

    /**
     * @return array
     */
    public function methodWithDocBlockReturn()
    {
        return [];
    }

    /**
     * @inheritdoc
     */
    public function inheritedMethod()
    {
    }

    public function interfaceMethod()
    {
    }
}

class ReflectionDocBlockFactoryChildFixture extends ReflectionDocBlockFactoryParentFixture
{
    /**
     * @inheritdoc
     */
    public function inheritedMethod()
    {
    }
}

class ReflectionDocBlockFactoryParentFixture
{
    /**
     * @return string
     */
    public function inheritedMethod()
    {
    }
}

interface ReflectionDocBlockFactoryTestInterface
{
    /**
     * @return void
     */
    public function interfaceMethod();
}
