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

namespace Tests\kuiper\swoole\pool;

use kuiper\swoole\pool\GeneratedClass;
use PHPUnit\Framework\TestCase;

class GeneratedClassTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir().'/kuiper_test';
        if (!is_dir($this->tempDir)) {
            mkdir($this->tempDir, 0777, true);
        }
    }

    protected function tearDown(): void
    {
        // Clean up test files
        if (is_dir($this->tempDir)) {
            $files = glob($this->tempDir.'/*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            rmdir($this->tempDir);
        }
    }

    public function testConstructorAndGetters(): void
    {
        $className = 'Test\\GeneratedClass';
        $code = '<?php class TestGeneratedClass {}';

        $generatedClass = new GeneratedClass($className, $code);

        $this->assertEquals($className, $generatedClass->getClassName());
        $this->assertEquals($code, $generatedClass->getCode());
    }

    public function testSaveCreatesFile(): void
    {
        $className = 'Test\\SavedClass';
        $code = '<?php class SavedClass {}';
        $fileName = $this->tempDir.'/SavedClass.php';

        $generatedClass = new GeneratedClass($className, $code);
        $generatedClass->save($fileName);

        $this->assertFileExists($fileName);
        $this->assertEquals($code, file_get_contents($fileName));
    }

    public function testSaveOverwritesExistingFile(): void
    {
        $className = 'Test\\OverwriteClass';
        $code1 = '<?php class OverwriteClass { public const V1 = 1; }';
        $code2 = '<?php class OverwriteClass { public const V2 = 2; }';
        $fileName = $this->tempDir.'/OverwriteClass.php';

        $generatedClass1 = new GeneratedClass($className, $code1);
        $generatedClass1->save($fileName);

        $this->assertStringContainsString('V1 = 1', file_get_contents($fileName));

        $generatedClass2 = new GeneratedClass($className, $code2);
        $generatedClass2->save($fileName);

        $this->assertStringContainsString('V2 = 2', file_get_contents($fileName));
        $this->assertStringNotContainsString('V1 = 1', file_get_contents($fileName));
    }

    public function testSaveCreatesDirectoryIfNeeded(): void
    {
        $className = 'Test\\NestedClass';
        $code = '<?php class NestedClass {}';
        $fileName = $this->tempDir.'/nested/dir/NestedClass.php';

        $generatedClass = new GeneratedClass($className, $code);
        $generatedClass->save($fileName);

        $this->assertFileExists($fileName);
        $this->assertEquals($code, file_get_contents($fileName));
    }

    public function testEvalCreatesClass(): void
    {
        $className = 'Test\\EvaluatedClass';
        $code = '<?php class TestEvaluatedClass { public static function getValue() { return 42; } }';

        $generatedClass = new GeneratedClass($className, $code);

        $this->assertFalse(class_exists('TestEvaluatedClass', false));

        $generatedClass->eval();

        $this->assertTrue(class_exists('TestEvaluatedClass', false));
        $this->assertEquals(42, \TestEvaluatedClass::getValue());
    }

    public function testEvalDoesNotCreateClassIfAlreadyExists(): void
    {
        $className = 'Test\\DuplicateClass';
        $code1 = '<?php class TestDuplicateClass { public const VERSION = 1; }';

        $generatedClass1 = new GeneratedClass($className, $code1);
        $generatedClass1->eval();

        $this->assertEquals(1, \TestDuplicateClass::VERSION);

        // Try to eval different code for the same class name
        $code2 = '<?php class TestDuplicateClass { public const VERSION = 2; }';
        $generatedClass2 = new GeneratedClass($className, $code2);
        $generatedClass2->eval();

        // Class should still have the original version
        $this->assertEquals(1, \TestDuplicateClass::VERSION);
    }

    public function testEvalWithSyntaxError(): void
    {
        $className = 'Test\\SyntaxErrorClass';
        $code = '<?php class SyntaxErrorClass {'; // Missing closing brace

        $generatedClass = new GeneratedClass($className, $code);

        $this->expectException(\ParseError::class);
        $generatedClass->eval();
    }

    public function testEvalWithMultipleClasses(): void
    {
        $classNames = [
            'Test\\ClassA',
            'Test\\ClassB',
            'Test\\ClassC',
        ];

        foreach ($classNames as $className) {
            $shortName = substr($className, strrpos($className, '\\') + 1);
            $code = '<?php class '.$shortName.' { public static function getName() { return "'.$shortName.'"; } }';

            $generatedClass = new GeneratedClass($className, $code);
            $generatedClass->eval();

            $this->assertTrue(class_exists($shortName, false));
            $this->assertEquals($shortName, $shortName::getName());
        }
    }

    public function testGetCodeReturnsSameInstance(): void
    {
        $className = 'Test\\CodeClass';
        $code = '<?php class CodeClass {}';

        $generatedClass = new GeneratedClass($className, $code);

        $code1 = $generatedClass->getCode();
        $code2 = $generatedClass->getCode();

        $this->assertSame($code, $code1);
        $this->assertSame($code, $code2);
    }

    public function testGetClassNameReturnsSameInstance(): void
    {
        $className = 'Test\\NameClass';
        $code = '<?php class NameClass {}';

        $generatedClass = new GeneratedClass($className, $code);

        $name1 = $generatedClass->getClassName();
        $name2 = $generatedClass->getClassName();

        $this->assertSame($className, $name1);
        $this->assertSame($className, $name2);
    }

    public function testWithComplexCode(): void
    {
        $className = 'Test\\ComplexClass';
        $code = <<<'PHP'
<?php
class TestComplexClass
{
    private string $name;

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }
}
PHP;

        $generatedClass = new GeneratedClass($className, $code);
        $generatedClass->eval();

        $this->assertTrue(class_exists('TestComplexClass', false));

        $instance = new \TestComplexClass('test');
        $this->assertEquals('test', $instance->getName());

        $instance->setName('updated');
        $this->assertEquals('updated', $instance->getName());
    }

    public function testWithNamespaceInCode(): void
    {
        $className = 'Test\\NamespaceClass';
        $code = <<<'PHP'
<?php
namespace Test;

class NamespaceClass
{
    public static function getNamespace(): string
    {
        return __NAMESPACE__;
    }
}
PHP;

        $generatedClass = new GeneratedClass($className, $code);
        $generatedClass->eval();

        $this->assertTrue(class_exists('Test\\NamespaceClass', false));
        $this->assertEquals('Test', \Test\NamespaceClass::getNamespace());
    }

    public function testReadonlyProperties(): void
    {
        $className = 'TestClass';
        $code = '<?php class TestClass {}';

        $generatedClass = new GeneratedClass($className, $code);

        // Test that className and code are readonly
        $reflection = new \ReflectionClass($generatedClass);

        $classNameProperty = $reflection->getProperty('className');
        $codeProperty = $reflection->getProperty('code');

        $this->assertTrue($classNameProperty->isReadOnly());
        $this->assertTrue($codeProperty->isReadOnly());
    }

    public function testWithInterfaceCode(): void
    {
        $className = 'Test\\TestInterface';
        $code = <<<'PHP'
<?php
interface TestInterface
{
    public function process(): string;
}
PHP;

        $generatedClass = new GeneratedClass($className, $code);
        $generatedClass->eval();

        $this->assertTrue(interface_exists('TestInterface', false));
    }

    public function testWithTraitCode(): void
    {
        $className = 'Test\\TestTrait';
        $code = <<<'PHP'
<?php
trait TestTrait
{
    public function getTraitName(): string
    {
        return 'TestTrait';
    }
}
PHP;

        $generatedClass = new GeneratedClass($className, $code);
        $generatedClass->eval();

        $this->assertTrue(trait_exists('TestTrait', false));
    }

    public function testWithAnonymousClassReference(): void
    {
        // Ensure class name can be any valid string
        $className = 'TestClass@anonymous';
        $code = '<?php class TestClass {}';

        $generatedClass = new GeneratedClass($className, $code);

        $this->assertEquals($className, $generatedClass->getClassName());
    }
}
