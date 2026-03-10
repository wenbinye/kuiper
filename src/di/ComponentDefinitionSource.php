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

    public function __construct(
        private readonly ComponentCollection $componentCollection,
    ) {
    }

    public function getDefinition(string $name): ?Definition
    {
        return $this->getDefinitions()[$name] ?? null;
    }

    public function getDefinitions(): array
    {
        if (empty($this->definitions)) {
            foreach ($this->componentCollection->get(ComponentAttribute::class, \ReflectionAttribute::IS_INSTANCEOF) as $component) {
                $componentClass = $component->getComponentClass();
                $className = $componentClass->getName();

                if (!$componentClass->isInstantiable()) {
                    $reason = $this->getNonInstantiableReason($componentClass);
                    throw new InvalidAttribute(sprintf('Cannot use %s attribute on %s: %s Only concrete classes (non-abstract, non-interface) can be used as components. Ensure the class has a proper constructor and is not marked as abstract or interface.', get_class($component), $className, $reason));
                }
                $attribute = $component->getComponentAttribute();

                // 始终创建类本身的 AutowireDefinition
                $this->definitions[$className] = new AutowireDefinition($className);

                // 如果指定了 value，添加别名
                if (!empty($attribute->value)) {
                    $this->definitions[$attribute->value] = new Reference($className);
                } else {
                    // 没有 value 时，使用接口名作为别名
                    foreach ($componentClass->getInterfaceNames() as $interfaceName) {
                        $this->definitions[$interfaceName] = new Reference($className);
                    }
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
