<?php

namespace kuiper\di;

use DI\Attribute\Inject;
use kuiper\TestCase;
use DI\ContainerBuilder;
use Psr\Container\ContainerInterface;
use function DI\factory;

class Bar
{
}

class Foo
{
    public function __construct(private readonly Bar $bar)
    {
    }
}

class PhpDiTest extends TestCase
{
    public function testDefault()
    {
        $builder = new ContainerBuilder();
        $builder->addDefinitions([
            Foo::class => \DI\autowire(Foo::class),
        ]);
        $container = $builder->build();
        $obj = $container->get(Foo::class);
        var_export($obj);
    }

    public function testFactory()
    {
        $builder = new ContainerBuilder();
        $builder->useAttributes(true);
        $builder->addDefinitions([
            'options' => [],
            'foo' => factory(function(#[Inject('options')] array $options) {
                return (object)$options;
            }),
        ]);
        $container = $builder->build();
        $obj = $container->get('foo');
        var_export($obj);
    }
}