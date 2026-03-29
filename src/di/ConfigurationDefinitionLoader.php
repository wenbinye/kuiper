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

    /**
     * Resolve method parameters by processing method-level and parameter-level Inject attributes.
     *
     * @param \ReflectionMethod $method The method to resolve parameters for
     *
     * @return array<string, mixed> Resolved parameters with DI references
     */
    private function resolveMethodParameters(\ReflectionMethod $method): array
    {
        $parameters = [];

        // Process method-level Inject attribute
        $this->resolveMethodLevelInject($method, $parameters);

        // Process parameter-level Inject attributes
        $this->resolveParameterLevelInject($method, $parameters);

        return $parameters;
    }

    /**
     * Resolve method-level Inject attribute.
     *
     * @param \ReflectionMethod    $method
     * @param array<string, mixed> &$parameters Parameters array to populate
     *
     * @param-out array<string, mixed> $parameters
     *
     * @return void
     */
    private function resolveMethodLevelInject(\ReflectionMethod $method, array &$parameters): void
    {
        $attributes = $method->getAttributes(Inject::class);
        if (empty($attributes)) {
            return;
        }

        /** @var Inject $inject */
        $inject = $attributes[0]->newInstance();
        // @phpstan-ignore paramOut.type
        foreach ($inject->getParameters() as $key => $parameterName) {
            // @phpstan-ignore paramOut.type
            $parameters[$key] = get($parameterName);
        }
    }

    /**
     * Resolve parameter-level Inject attributes.
     *
     * @param \ReflectionMethod    $method     The method to process
     * @param array<string, mixed> $parameters Parameters array to populate (passed by reference)
     *
     * @param-out array<string, mixed> $parameters
     *
     * @return void
     */
    private function resolveParameterLevelInject(\ReflectionMethod $method, array &$parameters): void
    {
        foreach ($method->getParameters() as $parameter) {
            $attributes = $parameter->getAttributes(Inject::class);
            if (empty($attributes)) {
                continue;
            }

            /** @var Inject $inject */
            $inject = $attributes[0]->newInstance();
            $parameters[$parameter->getName()] = get($inject->getName());
        }
    }
}
