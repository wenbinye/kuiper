<?php

declare(strict_types=1);

namespace kuiper\di\tests;

use kuiper\di\attribute\Component;
use kuiper\di\attribute\Service;
use kuiper\di\Component as ComponentEntity;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class ComponentTest extends TestCase
{
    public function testConstructorAndGetters(): void
    {
        $attribute = new Component();
        $reflectionClass = new ReflectionClass($this->TestClass());
        $component = new ComponentEntity($attribute, $reflectionClass);

        $this->assertSame($attribute, $component->getComponentAttribute());
        $this->assertSame($reflectionClass, $component->getComponentClass());
    }

    public function testGetComponentAttribute(): void
    {
        $componentAttribute = new Component();
        $reflectionClass = new ReflectionClass($this->TestClass());
        $component = new ComponentEntity($componentAttribute, $reflectionClass);

        $this->assertSame($componentAttribute, $component->getComponentAttribute());
    }

    public function testGetComponentClass(): void
    {
        $componentAttribute = new Component();
        $reflectionClass = new ReflectionClass($this->TestClass());
        $component = new ComponentEntity($componentAttribute, $reflectionClass);

        $this->assertSame($reflectionClass, $component->getComponentClass());
        $this->assertSame($this->TestClass(), $component->getComponentClass()->getName());
    }

    public function testComponentAttributeStorage(): void
    {
        $componentAttribute = new Service();
        $reflectionClass = new ReflectionClass($this->TestClass());
        $component = new ComponentEntity($componentAttribute, $reflectionClass);

        $this->assertInstanceOf(Service::class, $component->getComponentAttribute());
        $this->assertInstanceOf(Component::class, $component->getComponentAttribute());
    }

    public function testComponentClassReflection(): void
    {
        $componentAttribute = new Component();
        $reflectionClass = new ReflectionClass(ComponentTest::class);
        $component = new ComponentEntity($componentAttribute, $reflectionClass);

        $this->assertTrue($component->getComponentClass()->isInstance($this));
    }

    private function TestClass(): string
    {
        return ComponentTest::class;
    }
}
