<?php

declare(strict_types=1);

namespace kuiper\reflection\analysis;

use kuiper\reflection\ReflectionAttributeInterface;

/**
 * Metadata for a PHP 8 Attribute.
 * Stores attribute information extracted during static analysis.
 */
class AttributeMetadata implements ReflectionAttributeInterface
{
    private string $name;
    /** @var array<array{type: string, value: mixed, name: string|null}> */
    private array $arguments;

    /**
     * @param string                                                      $name      Fully qualified attribute class name
     * @param array<array{type: string, value: mixed, name: string|null}> $arguments Serialized arguments
     */
    public function __construct(string $name, array $arguments = [])
    {
        $this->name = $name;
        $this->arguments = $arguments;
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return array<array{type: string, value: mixed, name: string|null}>
     */
    public function getArguments(): array
    {
        return $this->arguments;
    }

    public function newInstance(): object
    {
        if (!class_exists($this->name)) {
            throw new \ReflectionException("Attribute class '{$this->name}' does not exist");
        }

        // Convert arguments to actual values
        $args = $this->prepareConstructorArguments();

        // Use reflection to create instance with named parameters
        try {
            $reflectionClass = new \ReflectionClass($this->name);

            if (empty($args)) {
                return $reflectionClass->newInstance();
            }

            // Try to instantiate with named parameters (PHP 8+)
            return $this->createInstanceWithNamedParams($reflectionClass, $args);
        } catch (\Throwable $e) {
            throw new \ReflectionException("Failed to instantiate attribute '{$this->name}': ".$e->getMessage(), 0, $e);
        }
    }

    /**
     * Prepares constructor arguments from stored metadata.
     *
     * @return array<string, mixed>
     */
    private function prepareConstructorArguments(): array
    {
        $args = [];
        foreach ($this->arguments as $arg) {
            $value = $this->convertArgumentValue($arg);
            $paramName = $arg['name'];

            if (null !== $paramName) {
                // Named parameter
                $args[$paramName] = $value;
            } else {
                // Positional parameter - will be handled separately
                $args[] = $value;
            }
        }

        return $args;
    }

    /**
     * Creates instance with named parameters.
     *
     * @param \ReflectionClass     $reflectionClass
     * @param array<string, mixed> $args
     *
     * @return object
     */
    private function createInstanceWithNamedParams(\ReflectionClass $reflectionClass, array $args): object
    {
        // Check if all arguments are named
        $allNamed = array_keys($args) !== range(0, count($args) - 1);

        if ($allNamed) {
            // Use named parameters (PHP 8.0+)
            return $reflectionClass->newInstance(...$this->buildNamedArgsList($reflectionClass, $args));
        }

        // Use positional parameters
        return $reflectionClass->newInstance(...array_values($args));
    }

    /**
     * Builds named arguments list matching constructor signature.
     *
     * @param \ReflectionClass     $reflectionClass
     * @param array<string, mixed> $args
     *
     * @return array
     */
    private function buildNamedArgsList(\ReflectionClass $reflectionClass, array $args): array
    {
        $constructor = $reflectionClass->getConstructor();
        if (null === $constructor) {
            return [];
        }

        $params = $constructor->getParameters();
        $argList = [];

        foreach ($params as $param) {
            $paramName = $param->getName();
            if (array_key_exists($paramName, $args)) {
                $argList[] = $args[$paramName];
            } elseif (!$param->isOptional()) {
                throw new \ReflectionException("Missing required parameter '{$paramName}' for attribute '{$this->name}'");
            }
        }

        return $argList;
    }

    /**
     * Converts stored argument value to actual value.
     *
     * @param array{type: string, value: mixed, name: string|null} $arg
     *
     * @return mixed
     */
    private function convertArgumentValue(array $arg): mixed
    {
        return match ($arg['type']) {
            'scalar', 'array' => $arg['value'],
            'constant' => match ($arg['value']) {
                'true', 'TRUE' => true,
                'false', 'FALSE' => false,
                'null', 'NULL' => null,
                default => $arg['value'],
            },
            'class_constant' => constant($arg['value']['class'].'::'.$arg['value']['constant']),
            default => $arg['value'],
        };
    }

    /**
     * Serializes to array for caching.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'arguments' => $this->arguments,
        ];
    }

    /**
     * Creates from cached array.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['name'],
            $data['arguments'] ?? []
        );
    }
}
