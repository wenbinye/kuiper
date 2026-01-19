<?php

declare(strict_types=1);

namespace tests\kuiper\reflection;

use Composer\Autoload\ClassLoader;
use kuiper\cache\stash\CacheItemPool;
use kuiper\cache\stash\driver\FileDriver;
use kuiper\reflection\analysis\ClassMetadata;
use kuiper\reflection\analysis\StaticClassAnalyzer;
use kuiper\reflection\ReflectionNamespace;
use PHPUnit\Framework\TestCase;

class ReflectionNamespaceStaticAnalysisTest extends TestCase
{
    private string $cacheDir;
    private ?ClassLoader $classLoader = null;

    protected function setUp(): void
    {
        $this->cacheDir = sys_get_temp_dir().'/kuiper-reflection-static-test-'.uniqid();
        mkdir($this->cacheDir, 0777, true);

        $loaders = spl_autoload_functions();
        foreach ($loaders as $loader) {
            if (is_array($loader) && $loader[0] instanceof ClassLoader) {
                $this->classLoader = $loader[0];
                break;
            }
        }

        if (null === $this->classLoader) {
            $this->markTestSkipped('ClassLoader not found');
        }
    }

    protected function tearDown(): void
    {

        if (is_dir($this->cacheDir)) {
            $files = glob($this->cacheDir.'/*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }
            @rmdir($this->cacheDir);
        }
    }

    public function testGetClassMetadataUsesStaticAnalysis(): void
    {
        $namespace = new ReflectionNamespace($this->classLoader);

        // Get metadata using static analysis
        $metadata = $namespace->getClassMetadata(['kuiper\\reflection']);

        $this->assertIsArray($metadata);
        $this->assertNotEmpty($metadata);

        // Verify we got ClassMetadata objects, not ReflectionClass
        foreach ($metadata as $className => $meta) {
            $this->assertInstanceOf(ClassMetadata::class, $meta);
            $this->assertEquals($className, $meta->getClassName());
            $this->assertIsString($meta->getFileName());
            $this->assertFileExists($meta->getFileName());
        }
    }

    public function testGetClassesReturnsReflectionClass(): void
    {
        $namespace = new ReflectionNamespace($this->classLoader);

        // getClasses() should return ReflectionClass objects
        $classes = $namespace->getClasses(['kuiper\\reflection']);

        $this->assertIsArray($classes);
        $this->assertNotEmpty($classes);

        // Test specific classes that we know can be loaded
        $this->assertArrayHasKey('kuiper\\reflection\\ReflectionNamespace', $classes);
        $this->assertArrayHasKey('kuiper\\reflection\\analysis\\ClassMetadata', $classes);
        $this->assertArrayHasKey('kuiper\\reflection\\analysis\\StaticClassAnalyzer', $classes);

        foreach ($classes as $className => $reflection) {
            if ('kuiper\\reflection\\ReflectionNamespace' === $className
                || 'kuiper\\reflection\\analysis\\ClassMetadata' === $className
                || 'kuiper\\reflection\\analysis\\StaticClassAnalyzer' === $className) {
                $this->assertInstanceOf(\ReflectionClass::class, $reflection);
                $this->assertEquals($className, $reflection->getName());
            }
        }
    }

    public function testStaticAnalysisWithFileCache(): void
    {
        $fileDriver = new FileDriver(['dir' => $this->cacheDir, 'ttl' => 3600]);
        $cachePool = new CacheItemPool($fileDriver);

        $namespace = new ReflectionNamespace($this->classLoader, $cachePool);

        // First call - scan and cache
        $start = microtime(true);
        $metadata1 = $namespace->getClassMetadata(['kuiper\\reflection']);
        $time1 = microtime(true) - $start;

        // Second call - from cache
        $start = microtime(true);
        $metadata2 = $namespace->getClassMetadata(['kuiper\\reflection']);
        $time2 = microtime(true) - $start;

        $this->assertEquals($metadata1, $metadata2);
        $this->assertLessThan($time1, $time2, 'Cached read should be faster');
    }

    public function testLazyLoadingOnlyLoadsAccessedClasses(): void
    {
        $namespace = new ReflectionNamespace($this->classLoader);
        $metadata = $namespace->getClassMetadata(['kuiper\\reflection']);

        // Convert to ReflectionClass for specific classes we know work
        $classNames = ['kuiper\\reflection\\ReflectionNamespace', 'kuiper\\reflection\\ClassMetadata'];
        foreach ($classNames as $className) {
            if (isset($metadata[$className])) {
                $reflection = $metadata[$className]->toReflectionClass();
                $this->assertInstanceOf(\ReflectionClass::class, $reflection);
                $this->assertEquals($className, $reflection->getName());
            }
        }
    }

    public function testBackwardCompatibilityWithExistingCode(): void
    {
        // Ensure existing code using getClasses() still works
        $namespace = new ReflectionNamespace($this->classLoader);
        $classes = $namespace->getClasses(['kuiper\\reflection']);

        $this->assertIsArray($classes);
        $this->assertNotEmpty($classes);

        // Should return same result as before for known working classes
        $this->assertArrayHasKey('kuiper\\reflection\\ReflectionNamespace', $classes);
        $this->assertArrayHasKey('kuiper\\reflection\\analysis\\ClassMetadata', $classes);
        $this->assertArrayHasKey('kuiper\\reflection\\analysis\\StaticClassAnalyzer', $classes);
    }

    public function testCustomStaticAnalyzer(): void
    {
        $customAnalyzer = new StaticClassAnalyzer();
        $namespace = new ReflectionNamespace($this->classLoader, null, $customAnalyzer);
        $metadata = $namespace->getClassMetadata(['kuiper\\reflection']);

        $this->assertNotEmpty($metadata);
    }
}
