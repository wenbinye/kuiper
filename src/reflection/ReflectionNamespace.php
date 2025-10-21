<?php

declare(strict_types=1);

namespace kuiper\reflection;

use Composer\Autoload\ClassLoader;

class ReflectionNamespace
{
    /**
     * @var array<string, array<class-string, \ReflectionClass>>
     */
    private static array $localCache = [];

    /**
     * @var array
     */
    private array $namespaceDirs = [];

    public function __construct(ClassLoader $classLoader)
    {
        foreach ($classLoader->getPrefixesPsr4() as $namespace => $dirs) {
            foreach ($dirs as $dir) {
                $this->register($namespace, $dir);
            }
        }
    }

    /**
     * Registers directory for the namespace.
     *
     * @param string $namespace
     * @param string $dir
     *
     * @return static
     */
    public function register(string $namespace, string $dir): static
    {
        $namespace = $this->normalizeNamespace($namespace);
        $this->namespaceDirs[$namespace][$dir] = true;

        return $this;
    }

    private function normalizeNamespace(string $namespace): string
    {
        return trim($namespace, '\\').'\\';
    }

    private function getSourcePaths(array $namespaces): array
    {
        $dirs = [];
        foreach ($namespaces as $namespace) {
            $namespace = $this->normalizeNamespace($namespace);

            foreach ($this->namespaceDirs as $prefix => $prefixDirs) {
                if (empty($prefix) || str_starts_with($namespace, $prefix)) {
                    foreach (array_keys($prefixDirs) as $dir) {
                        $dir .= '/'.str_replace('\\', '/', substr($namespace, strlen($prefix)));
                        $dirs[] = $dir;
                    }
                }
            }
        }

        return $dirs;
    }

    public function getClasses(array $namespaces): array
    {
        $directories = $this->getSourcePaths($namespaces);
        $id = hash('xxh3', implode('', $directories));
        if (isset(self::$localCache[$id])) {
            return self::$localCache[$id];
        }

        $includedFiles = [];
        foreach ($directories as $dir) {
            $path = realpath($dir);
            if (false === $path) {
                continue;
            }

            $iterator = new \RegexIterator(
                new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS | \FilesystemIterator::FOLLOW_SYMLINKS),
                    \RecursiveIteratorIterator::LEAVES_ONLY
                ),
                '/^.+\.php$/i',
                \RecursiveRegexIterator::GET_MATCH
            );

            foreach ($iterator as $file) {
                $sourceFile = $file[0];
                if (isset($includedFiles[$sourceFile])) {
                    continue;
                }

                if (!preg_match('(^phar:)i', (string) $sourceFile)) {
                    $sourceFile = realpath($sourceFile);
                }

                try {
                    require_once $sourceFile;
                } catch (\Throwable) {
                    // invalid PHP file (example: missing parent class)
                    continue;
                }

                $includedFiles[$sourceFile] = true;
            }
        }

        $sortedClasses = get_declared_classes();
        sort($sortedClasses);
        $sortedInterfaces = get_declared_interfaces();
        sort($sortedInterfaces);
        $declared = [...$sortedClasses, ...$sortedInterfaces];
        $ret = [];
        foreach ($declared as $className) {
            $reflectionClass = new \ReflectionClass($className);
            $sourceFile = $reflectionClass->getFileName();
            if (isset($includedFiles[$sourceFile])) {
                $ret[$className] = $reflectionClass;
            }
        }

        return self::$localCache[$id] = $ret;
    }
}
