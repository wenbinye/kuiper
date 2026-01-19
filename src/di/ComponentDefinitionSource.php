<?php

declare(strict_types=1);

namespace kuiper\di;

use DI\Definition\AutowireDefinition;
use DI\Definition\Definition;
use DI\Definition\Exception\InvalidAttribute;
use DI\Definition\Reference;
use DI\Definition\Source\DefinitionSource;
use kuiper\di\attribute\Component as ComponentAttribute;
use kuiper\reflection\ReflectionClassInterface;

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
            foreach (ComponentCollection::getComponents(ComponentAttribute::class, \ReflectionAttribute::IS_INSTANCEOF) as $component) {
                $componentClass = $component->getComponentClass();
                $className = $componentClass->getName();

                if (!$componentClass->isInstantiable()) {
                    $reason = $this->getNonInstantiableReason($componentClass);
                    throw new InvalidAttribute(sprintf('Cannot use %s attribute on %s: %s Only concrete classes (non-abstract, non-interface) can be used as components. Ensure the class has a proper constructor and is not marked as abstract or interface.', get_class($component), $className, $reason));
                }
                $attribute = $component->getComponentAttribute();

                if (!empty($attribute->value)) {
                    $names = [$attribute->value];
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

    /**
     * Get a human-readable reason why a class is not instantiable from ClassMetadata.
     *
     * @param ReflectionClassInterface $class The class metadata to check
     *
     * @return string A descriptive message
     */
    private function getNonInstantiableReason(ReflectionClassInterface $class): string
    {
        if ($class->isInterface()) {
            return 'it is an interface. ';
        }

        if ($class->isAbstract()) {
            return 'it is an abstract class. ';
        }

        if ($class->isTrait()) {
            return 'it is a trait. ';
        }

            $reflection = $class->toReflectionClass();
            $constructor = $reflection->getConstructor();
            if ($constructor && !$constructor->isPublic()) {
                return 'the constructor is not public. ';
            }

        return 'it cannot be instantiated. ';
    }
}
