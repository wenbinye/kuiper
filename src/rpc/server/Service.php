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

namespace kuiper\rpc\server;

use kuiper\rpc\message\ServiceLocatorInterface;

class Service
{
    /**
     * @param callable[] $methods
     */
    public function __construct(
        private readonly ServiceLocatorInterface $serviceLocator,
        private readonly object $service,
        private readonly array $methods = [],
    ) {
    }

    public function getServiceLocator(): ServiceLocatorInterface
    {
        return $this->serviceLocator;
    }

    public function getService(): object
    {
        return $this->service;
    }

    /**
     * @return callable[]
     */
    public function getMethods(): array
    {
        return $this->methods;
    }

    public function hasMethod(string $name): bool
    {
        return isset($this->methods[$name]);
    }

    public function getMethod(string $name): ?callable
    {
        return $this->methods[$name] ?? null;
    }

    public static function fromObject(object $service, ServiceLocatorInterface $locator): self
    {
        $methods = [];
        $reflectionClass = new \ReflectionClass($service);
        foreach ($reflectionClass->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->isConstructor() || $method->isDestructor()) {
                continue;
            }
            $methods[$method->getName()] = [$service, $method->getName()];
        }

        return new self($locator, $service, $methods);
    }
}
