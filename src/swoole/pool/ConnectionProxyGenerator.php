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

namespace kuiper\swoole\pool;

use kuiper\reflection\exception\ClassNotFoundException;

/**
 * Type-safe connection proxy generator using laminas-code with file caching.
 */
class ConnectionProxyGenerator
{
    private const PROXY_NAMESPACE = 'KuiperGeneratedProxies';
    private const CACHE_SUBDIR = 'kuiper-proxies';

    private array $generatedClassCache = [];
    private readonly string $cacheDir;

    public function __construct(?string $cacheDir = null)
    {
        $this->cacheDir = $cacheDir ?? sys_get_temp_dir().'/'.self::CACHE_SUBDIR;
        $this->ensureCacheDirectory();
    }

    /**
     * @template T
     *
     * @param PoolFactoryInterface $poolFactory
     * @param class-string<T>      $className
     * @param callable             $connectionFactory
     *
     * @return object
     */
    public static function create(
        PoolFactoryInterface $poolFactory,
        string $className,
        callable $connectionFactory,
    ): object {
        $generator = new self();
        $generator->validateClassName($className);

        $proxyClassName = $generator->generateProxyClass($className);

        $pool = $poolFactory->create($className, $connectionFactory);

        return new $proxyClassName($pool);
    }

    /**
     * Generate proxy class for the given class/interface.
     * Uses file caching to avoid regenerating classes.
     *
     * @param class-string $className
     *
     * @return class-string proxy class name
     */
    public function generateProxyClass(string $className): string
    {
        if (isset($this->generatedClassCache[$className])) {
            return $this->generatedClassCache[$className];
        }

        $proxyClassName = $this->getProxyClassName($className);

        // Check if class already exists (may have been loaded by another generator instance)
        if (class_exists($proxyClassName, false)) {
            return $this->generatedClassCache[$className] = $proxyClassName;
        }

        $proxyFile = $this->getProxyFilePath($proxyClassName);

        if ($this->isCacheValid($className, $proxyFile)) {
            require_once $proxyFile;
        } else {
            $this->generateAndSaveProxy($className, $proxyClassName, $proxyFile);
            require_once $proxyFile;
        }

        return $this->generatedClassCache[$className] = $proxyClassName;
    }

    /**
     * Generate unique proxy class name based on original class name and hash.
     *
     * @param class-string $className
     */
    private function getProxyClassName(string $className): string
    {
        $hash = hash('sha256', $className);

        // Extract class name without namespace
        $parts = explode('\\', $className);
        $shortClassName = end($parts);

        return self::PROXY_NAMESPACE.'\\'.$shortClassName.'_'.$hash;
    }

    /**
     * Get proxy file path.
     *
     * @param class-string $proxyClassName
     */
    private function getProxyFilePath(string $proxyClassName): string
    {
        $parts = explode('\\', $proxyClassName);
        $filename = array_pop($parts).'.php';

        return $this->cacheDir.'/'.implode('/', $parts).'/'.$filename;
    }

    /**
     * Check if cached proxy file is valid.
     * Returns true if file exists and source class hasn't been modified.
     *
     * @param class-string $className
     */
    private function isCacheValid(string $className, string $proxyFile): bool
    {
        if (!file_exists($proxyFile)) {
            return false;
        }

        // Check if source file has been modified
        $reflection = new \ReflectionClass($className);
        $sourceFile = $reflection->getFileName();

        // For internal classes, always use cache if exists
        if (false === $sourceFile) {
            return true;
        }

        return filemtime($proxyFile) >= filemtime($sourceFile);
    }

    /**
     * Generate proxy class code and save to file.
     *
     * @param class-string $className
     * @param class-string $proxyClassName
     */
    private function generateAndSaveProxy(
        string $className,
        string $proxyClassName,
        string $filePath,
    ): void {
        $code = "<?php\n\n".$this->createClassGenerator($className, $proxyClassName);

        // Ensure directory exists
        $dir = dirname($filePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        // Atomic write using temp file
        $tempFile = $filePath.'.tmp.'.getmypid();
        file_put_contents($tempFile, $code);
        rename($tempFile, $filePath);
    }

    /**
     * Create class generator for proxy class.
     *
     * @param class-string $className
     * @param class-string $proxyClassName
     */
    /**
     * Create class generator for proxy class.
     * Returns the generated class code as string.
     *
     * @param class-string $className
     * @param class-string $proxyClassName
     */
    private function createClassGenerator(string $className, string $proxyClassName): string
    {
        // Split namespace and class name
        $parts = explode('\\', $proxyClassName);
        $namespace = array_shift($parts);
        $shortClassName = implode('\\', $parts);

        $reflection = new \ReflectionClass($className);

        $code = "namespace {$namespace};\n\n";
        $code .= 'use '.PoolHelper::class.";\n";
        $code .= 'use '.PoolInterface::class.";\n\n";

        // Class declaration
        if ($reflection->isInterface()) {
            $code .= "class {$shortClassName} implements \\{$className}\n";
        } else {
            $code .= "class {$shortClassName} extends \\{$className}\n";
        }

        $code .= "{\n";

        // Pool property
        $code .= "    /**\n";
        $code .= '     * @var \\'.PoolInterface::class."\n";
        $code .= "     */\n";
        $code .= "    private \$pool = null;\n\n";

        // Constructor
        $code .= '    public function __construct(\\'.PoolInterface::class." \$pool)\n";
        $code .= "    {\n";
        $code .= "        \$this->pool = \$pool;\n";
        $code .= "    }\n\n";

        // Destructor
        $code .= "    public function __destruct()\n";
        $code .= "    {\n";
        $code .= "        \$this->pool->close();\n";
        $code .= "    }\n\n";

        // Proxy methods for all public methods
        foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->isStatic() || $method->isConstructor() || $method->isDestructor()) {
                continue;
            }

            $code .= $this->createProxyMethod($method);
        }

        // __call magic method for interface proxy
        if ($reflection->isInterface()) {
            $code .= "    public function __call(string \$method, array \$args)\n";
            $code .= "    {\n";
            $code .= "        return PoolHelper::call(\$this->pool, function (\$conn) use (\$method, \$args) {\n";
            $code .= "            return \$conn->\$method(...\$args);\n";
            $code .= "        });\n";
            $code .= "    }\n";
        }

        $code .= "}\n";

        return $code;
    }

    /**
     * Create proxy method that forwards calls to pooled connection.
     * Returns raw method code as string since MethodGenerator doesn't handle nullable types well.
     */
    private function createProxyMethod(\ReflectionMethod $method): string
    {
        $methodName = $method->getName();
        $returnType = $method->getReturnType();

        // Build parameter list
        $paramSignatures = [];
        $paramNames = [];
        foreach ($method->getParameters() as $param) {
            $signature = '$'.$param->getName();
            $paramNames[] = '$'.$param->getName();

            if ($param->isVariadic()) {
                $signature = '...'.$signature;
            }

            if ($param->hasType()) {
                $type = $param->getType();
                $typeName = (string) $type; // This already includes '?' for nullable types
                $signature = "{$typeName} {$signature}";
            }

            if ($param->isPassedByReference()) {
                $signature = '&'.$signature;
            }

            if ($param->isDefaultValueAvailable()) {
                $signature .= ' = '.var_export($param->getDefaultValue(), true);
            }

            $paramSignatures[] = $signature;
        }

        // Build return type
        $returnTypeStr = '';
        if (null !== $returnType) {
            $type = (string) $returnType; // This already includes '?' for nullable types
            $returnTypeStr = ': '.$type;
        }

        // Generate method body
        $args = implode(', ', $paramNames);

        if ('void' === $returnType?->__toString()) {
            $body = 'PoolHelper::call($this->pool, function ($conn) {'."\n"
                ."    \$conn->$methodName($args);\n"
                .'});';
        } else {
            $body = 'return PoolHelper::call($this->pool, function ($conn) {'."\n"
                ."    return \$conn->$methodName($args);\n"
                .'});';
        }

        // Build complete method
        $methodCode = "    public function {$methodName}(".implode(', ', $paramSignatures)."){$returnTypeStr}\n";
        $methodCode .= "    {\n";
        $methodCode .= "        {$body}\n";
        $methodCode .= "    }\n";

        return $methodCode;
    }

    /**
     * Ensure cache directory exists.
     */
    private function ensureCacheDirectory(): void
    {
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0755, true);
        }
    }

    /**
     * Validate class name exists and is valid.
     */
    private static function validateClassName(string $className): void
    {
        if (empty($className)) {
            throw new \InvalidArgumentException('Class name cannot be empty');
        }

        if (!preg_match('/^[a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*(\\\\[a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*)*$/', $className)) {
            throw new \InvalidArgumentException(sprintf('Invalid class name: "%s"', $className));
        }

        if (!class_exists($className) && !interface_exists($className)) {
            throw new ClassNotFoundException(sprintf('Class or interface "%s" not found', $className));
        }
    }

    /**
     * Clear all cached proxy files.
     */
    public function clearCache(): void
    {
        $cacheDir = $this->cacheDir;

        if (is_dir($cacheDir)) {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($cacheDir, \RecursiveDirectoryIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );

            foreach ($files as $file) {
                if ($file->isDir()) {
                    rmdir($file->getPathname());
                } else {
                    unlink($file->getPathname());
                }
            }

            rmdir($cacheDir);
        }

        $this->generatedClassCache = [];
    }
}
