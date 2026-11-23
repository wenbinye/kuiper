<?php

declare(strict_types=1);

namespace kuiper\rpc\tests\server;

use kuiper\rpc\message\ServiceLocatorImpl;
use kuiper\rpc\server\Service;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;

class ServiceTest extends TestCase
{
    public function testOnlyInterfaceMethodsAreExposed(): void
    {
        $service = new ServiceWithInterface();
        $entity = Service::fromObject($service, new ServiceLocatorImpl('Svc', 'ns', '1.0'));

        $this->assertTrue($entity->hasMethod('greet'));
        $this->assertFalse($entity->hasMethod('internal'));
        $this->assertFalse($entity->hasMethod('setLogger'));
    }

    public function testFallbackFiltersInfrastructureMethods(): void
    {
        $service = new ServiceWithoutInterface();
        $entity = Service::fromObject($service, new ServiceLocatorImpl('Svc', 'ns', '1.0'));

        $this->assertTrue($entity->hasMethod('greet'));
        $this->assertFalse($entity->hasMethod('setLogger'));
        $this->assertFalse($entity->hasMethod('__call'));
    }
}

interface GreeterInterface
{
    public function greet(string $name): string;
}

class ServiceWithInterface implements GreeterInterface, LoggerAwareInterface
{
    use LoggerAwareTrait;

    public function greet(string $name): string
    {
        return 'Hello '.$name;
    }

    public function internal(): void
    {
    }
}

class ServiceWithoutInterface implements LoggerAwareInterface
{
    use LoggerAwareTrait;

    public function greet(string $name): string
    {
        return 'Hello '.$name;
    }

    public function __call(string $name, array $arguments): mixed
    {
        return null;
    }
}
