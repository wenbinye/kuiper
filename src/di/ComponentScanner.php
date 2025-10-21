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

class ComponentScanner
{
    /**
     * @var string[]
     */
    private array $excludeNamespaces = [];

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
            foreach ($reflectionClass->getAttributes(Component::class, \ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
                /** @var Component $attributeObj */
                $attributeObj = $attribute->newInstance();
                $attributeObj->setComponentClass($reflectionClass);
                ComponentCollection::register($attributeObj);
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
