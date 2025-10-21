<?php

namespace kuiper\di;

use kuiper\TestCase;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class Foo implements LoggerAwareInterface
{
    use LoggerAwareTrait;

    public function getLogger(): ?LoggerInterface
    {
        return $this->logger;
    }

}

class BeanAwareAutowireTest extends TestCase
{
    public function testAutowire()
    {
        $builder = new ContainerBuilder();
        $builder->addBeanAwareInjection(BeanAwareInjection::create(LoggerAwareInterface::class));
        $builder->addDefinitions([
            LoggerInterface::class => \DI\create(NullLogger::class)
        ]);
        $container = $builder->build();
        $foo = $container->get(Foo::class);
        $this->assertNotNull($foo->getLogger());
    }
}