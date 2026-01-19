<?php

declare(strict_types=1);

namespace kuiper\reflection;

use Composer\Autoload\ClassLoader;
use kuiper\reflection\analysis\ClassMetadata;
use kuiper\reflection\analysis\StaticClassAnalyzer;
use Psr\Cache\CacheItemPoolInterface;

class ReflectionNamespace
{
    /**
     * @var array<string, array<class-string, \ReflectionClass>>
     */
    private array $localCache = [];

    /**
     * @var CacheItemPoolInterface|null
     */
    private ?CacheItemPoolInterface $fileCache;

    /**
     * @var StaticClassAnalyzer|null
     */
    private ?StaticClassAnalyzer $staticAnalyzer;

    /**
     * @var array
     */
    private array $namespaceDirs = [];

    public function __construct(
        ClassLoader $classLoader,
        ?CacheItemPoolInterface $fileCache = null,
        ?StaticClassAnalyzer $staticAnalyzer = null,
    ) {
        $this->fileCache = $fileCache;
        $this->staticAnalyzer = $staticAnalyzer;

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

    /**
     * Gets class metadata for the specified namespaces (static analysis, zero code execution).
     *
     * @param string[] $namespaces List of namespaces
     *
     * @return array<string, ReflectionClassInterface> Mapping from class name to metadata
     */
    public function getClasses(array $namespaces): array
    {
        $directories = $this->getSourcePaths($namespaces);
        $id = hash('sha256', implode("\0", $directories));

        if (isset($this->localCache[$id])) {
            return $this->localCache[$id];
        }

        // Check file cache
        if (null !== $this->fileCache) {
            $cached = $this->getMetadataFromFileCache($id, $directories);
            if (null !== $cached) {
                $this->localCache[$id] = $cached;

                return $cached;
            }
        }

        // Execute static analysis
        $analyzer = $this->staticAnalyzer ?? new StaticClassAnalyzer();
        $classes = [];

        foreach ($directories as $dir) {
            $path = realpath($dir);
            if (false === $path) {
                continue;
            }

            $found = $analyzer->analyzeDirectory($path);
            $classes = array_merge($classes, $found);
        }

        // Save to cache
        $this->localCache[$id] = $classes;

        if (null !== $this->fileCache) {
            $this->saveMetadataToFileCache($id, $classes, $directories);
        }

        return $classes;
    }

    /**
     * Gets class list from file cache.
     *
     * @param string   $cacheKey    Cache key
     * @param string[] $directories List of directories
     *
     * @return array|null Cached data, null if cache is invalid or not exists
     */
    private function getFromFileCache(string $cacheKey, array $directories): ?array
    {
        $item = $this->fileCache->getItem($cacheKey);
        if (!$item->isHit()) {
            return null;
        }

        $cached = $item->get();

        // Check if file signatures have changed
        if (isset($cached['signatures'])) {
            $currentSignatures = $this->getFileSignatures($directories);
            if ($cached['signatures'] !== $currentSignatures) {
                // Files have changed, delete cache
                $this->fileCache->deleteItem($cacheKey);

                return null;
            }
        }

        return $cached['classes'] ?? null;
    }

    /**
     * Gets class metadata from file cache.
     *
     * @param string   $cacheKey    Cache key
     * @param string[] $directories List of directories
     *
     * @return array|null Cached data, null if cache is invalid or not exists
     */
    private function getMetadataFromFileCache(string $cacheKey, array $directories): ?array
    {
        $item = $this->fileCache->getItem($cacheKey);
        if (!$item->isHit()) {
            return null;
        }

        $cached = $item->get();

        // Check if file signatures have changed
        if (isset($cached['signatures'])) {
            $currentSignatures = $this->getFileSignatures($directories);
            if ($cached['signatures'] !== $currentSignatures) {
                // Files have changed, delete cache
                $this->fileCache->deleteItem($cacheKey);

                return null;
            }
        }

        // Rebuild ClassMetadata objects
        if (isset($cached['metadata'])) {
            return array_map(
                fn ($data) => ClassMetadata::fromArray($data),
                $cached['metadata']
            );
        }

        return null;
    }

    /**
     * Saves class metadata to file cache.
     *
     * @param string                                  $cacheKey    Cache key
     * @param array<string, ReflectionClassInterface> $classes     List of class metadata
     * @param string[]                                $directories List of directories
     * @param int                                     $ttl         Cache TTL in seconds, default 1 hour
     */
    private function saveMetadataToFileCache(string $cacheKey, array $classes, array $directories, int $ttl = 3600): void
    {
        $this->fileCache->save(
            $this->fileCache->getItem($cacheKey)
                ->set([
                    'metadata' => array_map(fn ($m) => $m->toArray(), $classes),
                    'signatures' => $this->getFileSignatures($directories),
                    'timestamp' => time(),
                ])
                ->expiresAfter($ttl)
        );
    }

    /**
     * Saves class list to file cache.
     *
     * @param string   $cacheKey    Cache key
     * @param array    $classes     List of classes
     * @param string[] $directories List of directories
     * @param int      $ttl         Cache TTL in seconds, default 1 hour
     */
    private function saveToFileCache(string $cacheKey, array $classes, array $directories, int $ttl = 3600): void
    {
        $this->fileCache->save(
            $this->fileCache->getItem($cacheKey)
                ->set([
                    'classes' => $classes,
                    'signatures' => $this->getFileSignatures($directories),
                    'timestamp' => time(),
                ])
                ->expiresAfter($ttl)
        );
    }

    /**
     * Gets signatures of all PHP files in directories (for cache invalidation).
     *
     * @param string[] $directories List of directories
     *
     * @return array Mapping from file path to modification time
     */
    private function getFileSignatures(array $directories): array
    {
        $signatures = [];

        foreach ($directories as $dir) {
            $path = realpath($dir);
            if (false === $path) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS | \FilesystemIterator::FOLLOW_SYMLINKS),
                \RecursiveIteratorIterator::LEAVES_ONLY
            );

            foreach ($iterator as $file) {
                if ($file->isFile() && 'php' === $file->getExtension()) {
                    $signatures[$file->getPathname()] = $file->getMTime();
                }
            }
        }

        ksort($signatures);

        return $signatures;
    }

    /**
     * Scans directories to get class list.
     *
     * @param string[] $directories List of directories
     *
     * @return array Mapping from class name to ReflectionClass
     */
    private function scanClasses(array $directories): array
    {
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

                // Security check: Verify file content is a valid class file
                if (!$this->isValidClassFile($sourceFile)) {
                    continue;
                }

                try {
                    require_once $sourceFile;
                } catch (\Throwable $e) {
                    // Log error instead of silently ignoring
                    error_log(sprintf('Failed to load class file %s: %s', $sourceFile, $e->getMessage()));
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

        return $ret;
    }

    /**
     * Validates whether a file is a valid class file to prevent code injection attacks.
     *
     * @param string $sourceFile File path
     *
     * @return bool True if file contains class or interface declaration
     */
    private function isValidClassFile(string $sourceFile): bool
    {
        $content = file_get_contents($sourceFile);
        if (false === $content) {
            return false;
        }

        // Check if file contains class, interface or trait declaration
        if (!preg_match('/^\s*(?:abstract\s+|final\s+)?(?:class|interface|trait)\s+/m', $content)) {
            return false;
        }

        // Security check: Detect dangerous function calls (basic protection)
        // Note: This is only a basic check and cannot completely replace security audit
        $dangerousFunctions = ['eval\s*\(', 'assert\s*\(', 'create_function\s*\('];
        foreach ($dangerousFunctions as $pattern) {
            if (preg_match('/'.$pattern.'/i', $content)) {
                error_log(sprintf('Suspicious code detected in file %s', $sourceFile));

                return false;
            }
        }

        return true;
    }
}
