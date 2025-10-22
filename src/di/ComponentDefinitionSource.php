<?php

declare(strict_types=1);

namespace kuiper\di;

use DI\Definition\AutowireDefinition;
use DI\Definition\Definition;
use DI\Definition\Exception\InvalidAttribute;
use DI\Definition\Reference;
use DI\Definition\Source\DefinitionSource;

class ComponentDefinitionSource implements DefinitionSource
{
    private array $definitions = [];

    public function getDefinition(string $name): ?Definition
    {
        return $this->getDefinitions()[$name] ?? null;
    }

    public function getDefinitions(): array
    {
        if (empty($this->definitions)) {
            foreach (ComponentCollection::getComponents(attribute\Component::class, \ReflectionAttribute::IS_INSTANCEOF) as $service) {
                $componentClass = $service->getComponentClass();
                if (!$componentClass->isInstantiable()) {
                    throw new InvalidAttribute(sprintf('Cannot put attribute %s on %s, because %2$s cannot be instantiable', get_class($service), $componentClass->getName()));
                }
                $className = $componentClass->getName();
                if (!empty($service->value)) {
                    $names = [$service->value];
                } else {
                    $names = $componentClass->getInterfaceNames();
                    if (empty($names)) {
                        $names = [$className];
                    }
                }
                foreach ($names as $name) {
                    if ($name === $className) {
                        $definition = new AutowireDefinition($className);
                    } else {
                        $definition = new Reference($className);
                    }
                    $this->definitions[$name] = $definition;
                }
            }
        }

        return $this->definitions;
    }
}
