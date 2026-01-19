<?php

declare(strict_types=1);

namespace kuiper\reflection\resolution;

/**
 * Resolves relative class names to fully qualified class names.
 * Uses use statement parsing to understand class aliases.
 */
class FqcnResolver
{
    private UseStatementMap $useStatementMap;

    public function __construct(UseStatementMap $useStatementMap)
    {
        $this->useStatementMap = $useStatementMap;
    }

    /**
     * Resolves a class name to fully qualified name.
     *
     * @param string $className The class name to resolve
     * @param string $namespace The current namespace (fallback)
     *
     * @return string Fully qualified class name
     */
    public function resolve(string $className, string $namespace = ''): string
    {
        // Already fully qualified
        if (str_starts_with($className, '\\')) {
            return substr($className, 1);
        }

        // Special keywords
        if (in_array($className, ['self', 'static', '$this'], true)) {
            return $className;
        }

        // Try use statement map first (without fallback to use statement map's namespace)
        $resolved = $this->useStatementMap->resolveClassWithoutFallback($className);

        // If use statement map didn't have it (resolved equals original), try fallback namespace
        if ($resolved === $className && $namespace) {
            $resolved = $namespace.'\\'.$className;
        } elseif ($resolved === $className && $this->useStatementMap->getNamespace()) {
            // Use the use statement map's namespace as last resort
            $resolved = $this->useStatementMap->getNamespace().'\\'.$className;
        }

        return $resolved;
    }

    /**
     * Resolves multiple class names (batch operation).
     *
     * @param array<string> $classNames List of class names to resolve
     * @param string        $namespace  Current namespace
     *
     * @return array<string> Resolved fully qualified names
     */
    public function resolveAll(array $classNames, string $namespace = ''): array
    {
        return array_map(
            fn ($name) => $this->resolve($name, $namespace),
            $classNames
        );
    }

    /**
     * Gets the use statement map.
     */
    public function getUseStatementMap(): UseStatementMap
    {
        return $this->useStatementMap;
    }
}
