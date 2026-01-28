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

namespace kuiper\tests\benchmark;

use kuiper\reflection\parser\PhpstanTypeParser;
use kuiper\serializer\compiler\CompiledTypeValidator;
use kuiper\serializer\compiler\TypeValidationCodeGenerator;
use PHPUnit\Framework\TestCase;

/**
 * 性能基准测试: TypeFilterInterface vs CompiledTypeValidator.
 *
 * 用于量化两种类型验证方式的性能差异,帮助决定是否迁移
 */
class TypeFilterVsCompiledBenchmark extends TestCase
{
    private PhpstanTypeParser $parser;
    private ?CompiledTypeValidator $compiledValidator = null;
    private int $iterations = 100000;

    protected function setUp(): void
    {
        $this->parser = new PhpstanTypeParser();
    }

    /**
     * 基准测试 1: 字符串类型验证
     *
     * 测试基础类型的验证性能
     */
    public function testBenchmarkStringValidation(): void
    {
        $type = $this->parser->parse('string');
        $iterations = $this->iterations;

        // TypeFilterInterface 基准测试
        $start = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            $type->isValid('test string');
        }
        $typeFilterTime = microtime(true) - $start;

        // CompiledTypeValidator 基准测试
        $compiledValidator = $this->getCompiledValidator();
        $start = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            $compiledValidator->validate($type, 'test string');
        }
        $compiledTime = microtime(true) - $start;

        $this->printResults('String Type Validation', $iterations, $typeFilterTime, $compiledTime);
    }

    /**
     * 基准测试 2: 整数类型验证
     *
     * 测试整数类型验证(包含类型转换)
     */
    public function testBenchmarkIntValidation(): void
    {
        $type = $this->parser->parse('int');
        $iterations = $this->iterations;

        // TypeFilterInterface
        $start = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            $type->isValid(123);
        }
        $typeFilterTime = microtime(true) - $start;

        // CompiledTypeValidator
        $compiledValidator = $this->getCompiledValidator();
        $start = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            $compiledValidator->validate($type, 123);
        }
        $compiledTime = microtime(true) - $start;

        $this->printResults('Int Type Validation', $iterations, $typeFilterTime, $compiledTime);
    }

    /**
     * 基准测试 3: 布尔类型验证
     *
     * 测试布尔类型验证(支持多种格式)
     */
    public function testBenchmarkBoolValidation(): void
    {
        $type = $this->parser->parse('bool');
        $iterations = $this->iterations;

        // TypeFilterInterface
        $start = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            $type->isValid(true);
            $type->isValid(false);
            $type->isValid(1);
            $type->isValid(0);
        }
        $typeFilterTime = microtime(true) - $start;

        // CompiledTypeValidator
        $compiledValidator = $this->getCompiledValidator();
        $start = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            $compiledValidator->validate($type, true);
            $compiledValidator->validate($type, false);
            $compiledValidator->validate($type, 1);
            $compiledValidator->validate($type, 0);
        }
        $compiledTime = microtime(true) - $start;

        $this->printResults('Bool Type Validation', $iterations * 4, $typeFilterTime, $compiledTime);
    }

    /**
     * 基准测试 4: 数组类型验证
     *
     * 测试泛型数组验证性能
     */
    public function testBenchmarkIntArrayValidation(): void
    {
        $type = $this->parser->parse('int[]');
        $testArray = range(1, 100);
        $iterations = 10000; // 数组验证较慢,减少迭代次数

        // TypeFilterInterface
        $start = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            $type->isValid($testArray);
        }
        $typeFilterTime = microtime(true) - $start;

        // CompiledTypeValidator
        $compiledValidator = $this->getCompiledValidator();
        $start = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            $compiledValidator->validate($type, $testArray);
        }
        $compiledTime = microtime(true) - $start;

        $this->printResults('Int[] Array Validation', $iterations, $typeFilterTime, $compiledTime);
    }

    /**
     * 基准测试 5: 多维数组验证
     *
     * 测试嵌套数组类型验证
     */
    public function testBenchmarkNestedArrayValidation(): void
    {
        $type = $this->parser->parse('int[][]');
        $testArray = [range(1, 10), range(11, 20), range(21, 30)];
        $iterations = 10000;

        // TypeFilterInterface
        $start = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            $type->isValid($testArray);
        }
        $typeFilterTime = microtime(true) - $start;

        // CompiledTypeValidator
        $compiledValidator = $this->getCompiledValidator();
        $start = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            $compiledValidator->validate($type, $testArray);
        }
        $compiledTime = microtime(true) - $start;

        $this->printResults('Int[][] Nested Array Validation', $iterations, $typeFilterTime, $compiledTime);
    }

    /**
     * 基准测试 6: 联合类型验证
     *
     * 测试 string|int|null 联合类型
     */
    public function testBenchmarkUnionTypeValidation(): void
    {
        $type = $this->parser->parse('string|int|null');
        $iterations = $this->iterations;

        // TypeFilterInterface
        $start = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            $type->isValid('test');
            $type->isValid(123);
            $type->isValid(null);
        }
        $typeFilterTime = microtime(true) - $start;

        // CompiledTypeValidator
        $compiledValidator = $this->getCompiledValidator();
        $start = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            $compiledValidator->validate($type, 'test');
            $compiledValidator->validate($type, 123);
            $compiledValidator->validate($type, null);
        }
        $compiledTime = microtime(true) - $start;

        $this->printResults('Union Type (string|int|null) Validation', $iterations * 3, $typeFilterTime, $compiledTime);
    }

    /**
     * 基准测试 7: 类类型验证
     *
     * 测试 DateTime 类实例验证
     */
    public function testBenchmarkClassTypeValidation(): void
    {
        $type = $this->parser->parse(\DateTime::class);
        $testObject = new \DateTime();
        $iterations = $this->iterations;

        // TypeFilterInterface
        $start = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            $type->isValid($testObject);
        }
        $typeFilterTime = microtime(true) - $start;

        // CompiledTypeValidator
        $compiledValidator = $this->getCompiledValidator();
        $start = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            $compiledValidator->validate($type, $testObject);
        }
        $compiledTime = microtime(true) - $start;

        $this->printResults(\DateTime::class.' Type Validation', $iterations, $typeFilterTime, $compiledTime);
    }

    /**
     * 综合基准测试: 混合类型验证场景
     *
     * 模拟真实世界的序列化场景
     */
    public function testBenchmarkMixedTypeValidation(): void
    {
        $types = [
            'string' => 'hello',
            'int' => 123,
            'float' => 3.14,
            'bool' => true,
            'string[]' => ['a', 'b', 'c'],
            'int[]' => [1, 2, 3],
            'string|int' => 42,
            'DateTime' => new \DateTime(),
        ];
        $iterations = 10000;

        // TypeFilterInterface
        $start = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            foreach ($types as $typeString => $testValue) {
                $type = $this->parser->parse($typeString);
                $type->isValid($testValue);
            }
        }
        $typeFilterTime = microtime(true) - $start;

        // CompiledTypeValidator
        $compiledValidator = $this->getCompiledValidator();
        $start = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            foreach ($types as $typeString => $testValue) {
                $type = $this->parser->parse($typeString);
                $compiledValidator->validate($type, $testValue);
            }
        }
        $compiledTime = microtime(true) - $start;

        $this->printResults('Mixed Type Validation (Real-world Scenario)', $iterations * \count($types), $typeFilterTime, $compiledTime);
    }

    /**
     * 辅助方法: 获取 CompiledTypeValidator 实例
     */
    private function getCompiledValidator(): CompiledTypeValidator
    {
        if (null === $this->compiledValidator) {
            $this->compiledValidator = new CompiledTypeValidator(
                new TypeValidationCodeGenerator(),
                'test-secret-key', // secretKey (第2个参数)
                null, // cache
                null, // logger
            );
        }

        return $this->compiledValidator;
    }

    /**
     * 辅助方法: 打印基准测试结果
     */
    private function printResults(
        string $testName,
        int $iterations,
        float $typeFilterTime,
        float $compiledTime
    ): void {
        $typeFilterOpsPerSec = $iterations / $typeFilterTime;
        $compiledOpsPerSec = $iterations / $compiledTime;
        $speedup = $compiledTime / $typeFilterTime;
        $diffPercent = (($typeFilterTime - $compiledTime) / $compiledTime) * 100;

        echo "\n";
        echo str_repeat('=', 80)."\n";
        echo "📊 Benchmark: {$testName}\n";
        echo str_repeat('=', 80)."\n";
        echo \sprintf("Iterations:        %d\n", $iterations);
        echo \sprintf("\nTypeFilterInterface:\n");
        echo \sprintf("  Time:             %.4f seconds\n", $typeFilterTime);
        echo \sprintf("  Throughput:       %.0f ops/sec\n", $typeFilterOpsPerSec);
        echo \sprintf("\nCompiledTypeValidator:\n");
        echo \sprintf("  Time:             %.4f seconds\n", $compiledTime);
        echo \sprintf("  Throughput:       %.0f ops/sec\n", $compiledOpsPerSec);
        echo \sprintf("\n📈 Comparison:\n");
        echo \sprintf("  Speedup:          %.2fx (%s)\n",
            $speedup,
            $speedup > 1 ? 'TypeFilter is faster' : 'Compiled is faster'
        );
        echo \sprintf("  Difference:       %+.2f%%\n", $diffPercent);
        echo str_repeat('=', 80)."\n";
    }
}
