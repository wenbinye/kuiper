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

namespace kuiper\di;

use DI\Attribute\Inject;
use DI\Definition\FactoryDefinition;

use function DI\get;

use kuiper\di\attribute\Bean;

class ConfigurationDefinitionLoader
{
    public function __construct(private readonly ContainerBuilderInterface $containerBuilder)
    {
    }

    public function getDefinitions(object $configuration): array
    {
        $definitions = [];
        $reflectionClass = new \ReflectionClass($configuration);
        foreach ($reflectionClass->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            $reflectionAttributes = $method->getAttributes(Bean::class);
            if (empty($reflectionAttributes)) {
                continue;
            }
            /** @var Bean $bean */
            $bean = $reflectionAttributes[0]->newInstance();
            $definition = $this->createDefinition($bean, $configuration, $method);

            $definitions[$definition->getName()] = $definition;
        }
        if ($configuration instanceof DefinitionConfiguration) {
            foreach ($configuration->getDefinitions() as $name => $def) {
                $definitions[$name] = $def;
            }
        }

        return $definitions;
    }

    private function createDefinition(Bean $beanAnnotation, object $configuration, \ReflectionMethod $method): FactoryDefinition
    {
        $name = $beanAnnotation->getName();
        if (null === $name) {
            $returnType = $method->getReturnType();
            if ($returnType instanceof \ReflectionNamedType && !$returnType->isBuiltin()) {
                $name = $returnType->getName();
            } else {
                $name = $method->getName();
            }
        }

        return new FactoryDefinition($name, [$configuration, $method->getName()], $this->resolveMethodParameters($method));
    }

    private function resolveMethodParameters(\ReflectionMethod $method): array
    {
        $parameters = [];
        $attributes = $method->getAttributes(Inject::class);
        if (!empty($attributes)) {
            /** @var Inject $inject */
            $inject = $attributes[0]->newInstance();
            foreach ($inject->getParameters() as $key => $parameter) {
                $parameters[$key] = get($parameter);
            }
        }
        foreach ($method->getParameters() as $parameter) {
            $attributes = $parameter->getAttributes(Inject::class);
            if (!empty($attributes)) {
                /** @var Inject $inject */
                $inject = $attributes[0]->newInstance();
                $parameters[$parameter->getName()] = get($inject->getName());
            }
        }

        return $parameters;
    }
}
