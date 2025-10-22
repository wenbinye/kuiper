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

use Composer\Autoload\ClassLoader;
use kuiper\reflection\ReflectionNamespace;
use Symfony\Component\Console\Attribute\AsCommand;

class ComponentScanner
{
    /**
     * @var string[]
     */
    private array $excludeNamespaces = [];

    private static array $COMPONENT_ATTRIBUTES = [
        attribute\Component::class,
        AsCommand::class,
    ];

    public static function register(string $componentClass): void
    {
        if (!in_array($componentClass, self::$COMPONENT_ATTRIBUTES, true)) {
            self::$COMPONENT_ATTRIBUTES[] = $componentClass;
        }
    }

    public function __construct(
        private readonly ClassLoader $classLoader,
    ) {
    }

    public function exclude(string $namespace): void
    {
        $this->excludeNamespaces[] = $namespace;
    }

    public function scan(array $namespaces): void
    {
        $namespaces = array_reverse($namespaces);
        $ns = new ReflectionNamespace($this->classLoader);
        foreach ($ns->getClasses($namespaces) as $className => $reflectionClass) {
            if ($this->shouldIgnore($className)) {
                continue;
            }
            foreach (self::$COMPONENT_ATTRIBUTES as $attributeClass) {
                if (class_exists($attributeClass)) {
                    foreach ($reflectionClass->getAttributes($attributeClass, \ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
                        ComponentCollection::register(new Component($attribute->newInstance(), $reflectionClass));
                    }
                }
            }
        }
    }

    private function shouldIgnore(string $className): bool
    {
        foreach ($this->excludeNamespaces as $excludeNamespace) {
            if (str_starts_with($className, $excludeNamespace)) {
                return true;
            }
        }

        return false;
    }
}
