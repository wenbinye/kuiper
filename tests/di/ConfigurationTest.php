<?php

namespace kuiper\di;

use kuiper\TestCase;

use kuiper\di\fixtures\Bar;
use kuiper\di\fixtures\BeanConfiguration;

class ConfigurationTest extends TestCase
{
    public function testBeanConfiguration(): void
    {
        $builder = new ContainerBuilder();
        $builder->addConfiguration(new BeanConfiguration());
        $container = $builder->build();
        $bar = $container->get(Bar::class);
        // var_export($bar);
        $this->assertInstanceOf(Bar::class, $bar);
        $this->assertEquals('bar', $bar->name);
    }

    public function testInject(): void
    {
        $builder = new ContainerBuilder();
        $builder->addConfiguration(new BeanConfiguration());
        $container = $builder->build();
        $bar = $container->get('foo');
        // var_export($bar);
        $this->assertInstanceOf(Bar::class, $bar);
        $this->assertEquals('other', $bar->name);
    }
}