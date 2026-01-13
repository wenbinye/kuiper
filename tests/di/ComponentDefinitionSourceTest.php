<?php

declare(strict_types=1);

namespace kuiper\di\tests;

use DI\Definition\AutowireDefinition;
use DI\Definition\Exception\InvalidAttribute;
use DI\Definition\Reference;
use kuiper\di\attribute\Component;
use kuiper\di\attribute\Service;
use kuiper\di\Component as ComponentEntity;
use kuiper\di\ComponentCollection;
use kuiper\di\ComponentDefinitionSource;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class ComponentDefinitionSourceTest extends TestCase
{
    private ComponentDefinitionSource $source;

    protected function setUp(): void
    {
        parent::setUp();
        ComponentCollection::clearInstance();
        $this->source = new ComponentDefinitionSource();
    }

    protected function tearDown(): void
    {
        ComponentCollection::clearInstance();
        parent::tearDown();
    }

    public function testGetDefinitionReturnsNullForNonExistent(): void
    {
        $definition = $this->source->getDefinition('NonExistentClass');
        $this->assertNull($definition);
    }

    public function testGetDefinitionsEmptyCollection(): void
    {
        $definitions = $this->source->getDefinitions();
        $this->assertIsArray($definitions);
        $this->assertEmpty($definitions);
    }

    public function testGetDefinitionsCreatesAutowireDefinition(): void
    {
        eval('namespace kuiper\\di\\tests; class TestSimpleComponent4 { public function __construct() {} }');
        $reflectionClass = new ReflectionClass('kuiper\\di\\tests\\TestSimpleComponent4');
        $component = new ComponentEntity(new Component(), $reflectionClass);
        ComponentCollection::register($component);

        $definitions = $this->source->getDefinitions();

        $this->assertArrayHasKey('kuiper\\di\\tests\\TestSimpleComponent4', $definitions);
        $this->assertInstanceOf(AutowireDefinition::class, $definitions['kuiper\\di\\tests\\TestSimpleComponent4']);
    }

    public function testGetDefinitionsCreatesReferenceForInterface(): void
    {
        eval('namespace kuiper\\di\\tests; interface TestComponentInterface5 { public function test(): void; }');
        eval('namespace kuiper\\di\\tests; class TestComponentImplementation5 implements TestComponentInterface5 { public function test(): void {} }');

        $reflectionClass = new ReflectionClass('kuiper\\di\\tests\\TestComponentImplementation5');
        $component = new ComponentEntity(new Component(), $reflectionClass);
        ComponentCollection::register($component);

        $definitions = $this->source->getDefinitions();

        $this->assertArrayHasKey('kuiper\\di\\tests\\TestComponentInterface5', $definitions);
        $this->assertInstanceOf(Reference::class, $definitions['kuiper\\di\\tests\\TestComponentInterface5']);
    }

    public function testGetDefinitionsReturnsDefinitionForExistent(): void
    {
        eval('namespace kuiper\\di\\tests; class TestExistentComponent4 { public function __construct() {} }');
        $reflectionClass = new ReflectionClass('kuiper\\di\\tests\\TestExistentComponent4');
        $component = new ComponentEntity(new Component(), $reflectionClass);
        ComponentCollection::register($component);

        $definition = $this->source->getDefinition('kuiper\\di\\tests\\TestExistentComponent4');

        $this->assertNotNull($definition);
        $this->assertInstanceOf(AutowireDefinition::class, $definition);
    }

    public function testGetDefinitionsRegistersComponents(): void
    {
        eval('namespace kuiper\\di\\tests; class TestRegistersComponent4 { public function __construct() {} }');
        $reflectionClass = new ReflectionClass('kuiper\\di\\tests\\TestRegistersComponent4');
        $component = new ComponentEntity(new Component(), $reflectionClass);
        ComponentCollection::register($component);

        $definitions = $this->source->getDefinitions();

        $this->assertNotEmpty($definitions);
        $this->assertArrayHasKey('kuiper\\di\\tests\\TestRegistersComponent4', $definitions);
    }

    public function testGetDefinitionsUsesComponentName(): void
    {
        eval('namespace kuiper\\di\\tests; class TestComponentName4 { public function __construct() {} }');
        $reflectionClass = new ReflectionClass('kuiper\\di\\tests\\TestComponentName4');
        $component = new ComponentEntity(new Component(), $reflectionClass);
        ComponentCollection::register($component);

        $definitions = $this->source->getDefinitions();

        $this->assertArrayHasKey('kuiper\\di\\tests\\TestComponentName4', $definitions);
    }

    public function testGetDefinitionsThrowsForAbstractClass(): void
    {
        eval('namespace kuiper\\di\\tests; abstract class TestAbstractComponent5 { abstract public function test(): void; }');
        $reflectionClass = new ReflectionClass('kuiper\\di\\tests\\TestAbstractComponent5');
        $component = new ComponentEntity(new Component(), $reflectionClass);
        ComponentCollection::register($component);

        $this->expectException(InvalidAttribute::class);
        $this->expectExceptionMessage('it is an abstract class');

        $this->source->getDefinitions();
    }

    public function testGetDefinitionsThrowsForInterface(): void
    {
        eval('namespace kuiper\\di\\tests; interface TestInterfaceComponent5 { public function test(): void; }');
        $reflectionClass = new ReflectionClass('kuiper\\di\\tests\\TestInterfaceComponent5');
        $component = new ComponentEntity(new Component(), $reflectionClass);
        ComponentCollection::register($component);

        $this->expectException(InvalidAttribute::class);
        $this->expectExceptionMessage('it is an interface');

        $this->source->getDefinitions();
    }

    public function testGetDefinitionsThrowsForTrait(): void
    {
        eval('namespace kuiper\\di\\tests; trait TestTraitComponent5 { public function test(): void {} }');
        $reflectionClass = new ReflectionClass('kuiper\\di\\tests\\TestTraitComponent5');
        $component = new ComponentEntity(new Component(), $reflectionClass);
        ComponentCollection::register($component);

        $this->expectException(InvalidAttribute::class);
        $this->expectExceptionMessage('it is a trait');

        $this->source->getDefinitions();
    }

    public function testGetDefinitionsThrowsForNonPublicConstructor(): void
    {
        eval('namespace kuiper\\di\\tests; class TestPrivateConstructorComponent5 { private function __construct() {} }');
        $reflectionClass = new ReflectionClass('kuiper\\di\\tests\\TestPrivateConstructorComponent5');
        $component = new ComponentEntity(new Component(), $reflectionClass);
        ComponentCollection::register($component);

        $this->expectException(InvalidAttribute::class);
        $this->expectExceptionMessage('the constructor is not public');

        $this->source->getDefinitions();
    }

    public function testGetNonInstantiableReasonInterface(): void
    {
        eval('namespace kuiper\\di\\tests; interface TestReasonInterface5 { }');
        $reflectionClass = new ReflectionClass('kuiper\\di\\tests\\TestReasonInterface5');
        $reason = $this->callPrivateMethod($this->source, 'getNonInstantiableReason', [$reflectionClass]);
        $this->assertStringContainsString('interface', $reason);
    }

    public function testGetNonInstantiableReasonAbstract(): void
    {
        eval('namespace kuiper\\di\\tests; abstract class TestReasonAbstract5 { }');
        $reflectionClass = new ReflectionClass('kuiper\\di\\tests\\TestReasonAbstract5');
        $reason = $this->callPrivateMethod($this->source, 'getNonInstantiableReason', [$reflectionClass]);
        $this->assertStringContainsString('abstract class', $reason);
    }

    public function testGetNonInstantiableReasonTrait(): void
    {
        eval('namespace kuiper\\di\\tests; trait TestReasonTrait5 { }');
        $reflectionClass = new ReflectionClass('kuiper\\di\\tests\\TestReasonTrait5');
        $reason = $this->callPrivateMethod($this->source, 'getNonInstantiableReason', [$reflectionClass]);
        $this->assertStringContainsString('trait', $reason);
    }

    public function testGetNonInstantiableReasonNonPublicConstructor(): void
    {
        eval('namespace kuiper\\di\\tests; class TestReasonPrivateConstructor5 { private function __construct() {} }');
        $reflectionClass = new ReflectionClass('kuiper\\di\\tests\\TestReasonPrivateConstructor5');
        $reason = $this->callPrivateMethod($this->source, 'getNonInstantiableReason', [$reflectionClass]);
        $this->assertStringContainsString('constructor is not public', $reason);
    }

    public function testGetNonInstantiableReasonDefault(): void
    {
        eval('namespace kuiper\\di\\tests; class TestReasonDefault5 { private function __construct() {} }');
        $reflectionClass = new ReflectionClass('kuiper\\di\\tests\\TestReasonDefault5');
        $reason = $this->callPrivateMethod($this->source, 'getNonInstantiableReason', [$reflectionClass]);
        $this->assertStringContainsString('constructor is not public', $reason);
    }

    public function testGetDefinitionsCache(): void
    {
        eval('namespace kuiper\\di\\tests; class TestCacheComponent4 { public function __construct() {} }');
        $reflectionClass = new ReflectionClass('kuiper\\di\\tests\\TestCacheComponent4');
        $component = new ComponentEntity(new Component(), $reflectionClass);
        ComponentCollection::register($component);

        $definitions1 = $this->source->getDefinitions();
        $definitions2 = $this->source->getDefinitions();

        $this->assertSame($definitions1, $definitions2);
    }

    public function testGetDefinitionsIncludesServiceAttribute(): void
    {
        eval('namespace kuiper\\di\\tests; class TestServiceComponent5 { public function __construct() {} }');
        $reflectionClass = new ReflectionClass('kuiper\\di\\tests\\TestServiceComponent5');
        $component = new ComponentEntity(new Service(), $reflectionClass);
        ComponentCollection::register($component);

        $definitions = $this->source->getDefinitions();

        $this->assertArrayHasKey('kuiper\\di\\tests\\TestServiceComponent5', $definitions);
    }

    private function callPrivateMethod(object $object, string $method, array $args = []): mixed
    {
        $reflection = new ReflectionClass($object);
        $method = $reflection->getMethod($method);
        $method->setAccessible(true);

        return $method->invokeArgs($object, $args);
    }
}
