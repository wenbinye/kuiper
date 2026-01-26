<?php

declare(strict_types=1);

namespace kuiper\reflection\analysis;

use kuiper\reflection\ReflectionClassInterface;
use kuiper\reflection\resolution\FqcnResolver;
use kuiper\reflection\resolution\UseStatementMap;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Trait_;
use PhpParser\Node\Stmt\TraitUse;
use PhpParser\NodeVisitorAbstract;

/**
 * AST visitor to extract class information.
 */
class ClassNodeVisitor extends NodeVisitorAbstract
{
    private string $currentNamespace = '';
    private string $currentFile = '';
    private UseStatementMap $useStatementMap;
    private ?FqcnResolver $fqcnResolver = null;
    /** @var ReflectionClassInterface[] */
    private array $classes = [];

    public function __construct(string $fileName = '', ?UseStatementMap $useStatementMap = null)
    {
        $this->currentFile = $fileName;
        $this->useStatementMap = $useStatementMap ?? UseStatementMap::empty();
    }

    public function enterNode(Node $node): ?int
    {
        // Track namespace
        if ($node instanceof Namespace_) {
            $this->currentNamespace = $node->name ? $node->name->toString() : '';

            return null;
        }

        // Extract class metadata
        if ($node instanceof Class_ || $node instanceof Interface_ || $node instanceof Trait_) {
            $this->extractClassInfo($node);
        }

        return null;
    }

    /**
     * @return ReflectionClassInterface[]
     */
    public function getClasses(): array
    {
        return $this->classes;
    }

    /**
     * @param Class_|Interface_|Trait_ $node
     */
    private function extractClassInfo($node): void
    {
        if (!$node->name) {
            return; // Anonymous class
        }

        $className = $node->name->toString();
        $fullyQualifiedName = $this->currentNamespace
            ? $this->currentNamespace.'\\'.$className
            : $className;

        // Determine type
        $type = $node instanceof Interface_ ? 'interface'
            : ($node instanceof Trait_ ? 'trait' : 'class');

        // Extract parent class
        $parentClass = null;
        if ($node instanceof Class_ && $node->extends) {
            $parentClass = $this->resolveName($node->extends);
        }

        // Extract interfaces
        $interfaces = [];
        if ($node instanceof Class_ || $node instanceof Interface_) {
            foreach ($node->implements as $interface) {
                $interfaces[] = $this->resolveName($interface);
            }
        }

        // Extract traits from TraitUse statements
        $traits = [];
        if ($node instanceof Class_ || $node instanceof Trait_) {
            if (isset($node->stmts)) {
                foreach ($node->stmts as $stmt) {
                    if ($stmt instanceof TraitUse) {
                        foreach ($stmt->traits as $trait) {
                            $traits[] = $this->resolveName($trait);
                        }
                    }
                }
            }
        }

        // Extract modifiers
        $abstract = $node instanceof Class_ && $node->isAbstract();
        $final = $node instanceof Class_ && $node->isFinal();
        $readonly = $node instanceof Class_ && $node->isReadonly();

        // Extract attributes
        $attributes = [];
        if (isset($node->attrGroups)) {
            foreach ($node->attrGroups as $attrGroup) {
                foreach ($attrGroup->attrs as $attr) {
                    $attributes[] = $this->parseAttribute($attr);
                }
            }
        }

        $this->classes[] = new ClassMetadata(
            $fullyQualifiedName,
            $this->currentNamespace,
            $this->currentFile,
            $type,
            $parentClass,
            $interfaces,
            $traits,
            $abstract,
            $final,
            $readonly,
            $attributes
        );
    }

    private function resolveName($name): string
    {
        if ($name instanceof FullyQualified) {
            return $name->toString();
        }

        $nameStr = $name->toString();

        // Check if it's already fully qualified (starts with \)
        if (str_starts_with($nameStr, '\\')) {
            return substr($nameStr, 1); // Remove leading backslash
        }

        // Use FqcnResolver to resolve the name using use statements
        if (null === $this->fqcnResolver) {
            $this->fqcnResolver = new FqcnResolver($this->useStatementMap);
        }

        return $this->fqcnResolver->resolve($nameStr, $this->currentNamespace);
    }

    /**
     * Parses a PHP-Parser Attribute node into AttributeMetadata.
     *
     * @param Node\Attribute $attrNode
     *
     * @return AttributeMetadata
     */
    private function parseAttribute($attrNode): AttributeMetadata
    {
        // Resolve attribute class name
        $name = $this->resolveName($attrNode->name);

        // Parse arguments
        $arguments = [];
        foreach ($attrNode->args as $arg) {
            $arguments[] = $this->parseArgument($arg);
        }

        return new AttributeMetadata($name, $arguments);
    }

    /**
     * Parses attribute argument from AST node.
     *
     * @param Arg $arg
     *
     * @return array{type: string, value: mixed, name: string|null}
     */
    private function parseArgument(Arg $arg): array
    {
        $value = $arg->value;
        $paramName = $arg->name ? $arg->name->toString() : null;

        // Handle scalar values (string, int, float, bool)
        if ($value instanceof Scalar) {
            return [
                'type' => 'scalar',
                'value' => $value->value,
                'name' => $paramName,
            ];
        }

        // Handle arrays
        if ($value instanceof Array_) {
            return [
                'type' => 'array',
                'value' => $this->parseArray($value),
                'name' => $paramName,
            ];
        }

        // Handle constants (true, false, null)
        if ($value instanceof ConstFetch) {
            return [
                'type' => 'constant',
                'value' => $value->name->toString(),
                'name' => $paramName,
            ];
        }

        // Handle class constants (ClassName::CONSTANT)
        if ($value instanceof ClassConstFetch) {
            return [
                'type' => 'class_constant',
                'class' => $this->resolveName($value->class),
                'constant' => $value->name->toString(),
                'name' => $paramName,
            ];
        }

        // For complex expressions we can't evaluate statically
        return [
            'type' => 'expression',
            'expr_type' => $value->getType(),
            'name' => $paramName,
        ];
    }

    /**
     * Parses array node into PHP array.
     *
     * @param Array_ $array
     *
     * @return array
     */
    private function parseArray(Array_ $array): array
    {
        $result = [];
        foreach ($array->items as $item) {
            if (null === $item) {
                continue;
            }

            $value = $this->parseArrayValue($item->value);

            if (null === $item->key) {
                // Indexed array item
                $result[] = $value;
            } else {
                // Associative array item
                $key = $this->parseArrayValue($item->key);
                $result[$key] = $value;
            }
        }

        return $result;
    }

    /**
     * Parses a value from an array item.
     *
     * @param Expr $value
     *
     * @return mixed
     */
    private function parseArrayValue(Expr $value): mixed
    {
        // Handle scalar values
        if ($value instanceof Scalar) {
            return $value->value;
        }

        // Handle nested arrays
        if ($value instanceof Array_) {
            return $this->parseArray($value);
        }

        // Handle constants
        if ($value instanceof ConstFetch) {
            $constName = $value->name->toString();

            return match ($constName) {
                'true', 'TRUE' => true,
                'false', 'FALSE' => false,
                'null', 'NULL' => null,
                default => $constName,
            };
        }

        // Handle class constants
        if ($value instanceof ClassConstFetch) {
            return $this->resolveName($value->class).'::'.$value->name->toString();
        }

        // For other types, return as string representation
        return $value->getType();
    }
}
