<?php

namespace kuiper\di;

use kuiper\TestCase;
use DI\ContainerBuilder;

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
}