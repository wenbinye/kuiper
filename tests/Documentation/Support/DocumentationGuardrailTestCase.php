<?php

declare(strict_types=1);

namespace kuiper\Documentation\Support;

use PHPUnit\Framework\TestCase;

/**
 * 文档防线的测试基类.
 *
 * 子类只需声明自己负责的模块，基类负责：
 *
 * 1. 遍历该模块下**全部**文档，抽取 PHP 代码块；
 * 2. 对每个代码块执行符号存在性与调用合法性校验；
 * 3. 断言「没有问题」——任何照抄即崩的示例都会让 CI 变红。
 *
 * 另有 {@see testAllModulesHaveCoverage()} 断言「每个模块都被防线覆盖」，
 * 防止将来新增模块时忘记接入防线。
 */
abstract class DocumentationGuardrailTestCase extends TestCase
{
    /**
     * 全部需要防线的模块.
     */
    public const MODULES = [
        'cache',
        'di',
        'logger',
        'otel',
        'reflection',
        'resilience',
        'rpc',
        'serializer',
        'swoole',
        'web',
    ];

    protected static ?SymbolIndex $symbolIndex = null;

    protected static ?GuardrailRunner $runner = null;

    /**
     * 当前测试负责的模块.
     */
    abstract protected function module(): string;

    /**
     * docs/ 目录绝对路径.
     */
    final protected static function docsDir(): string
    {
        return dirname(__DIR__, 3).'/docs';
    }

    /**
     * 框架源码目录绝对路径.
     */
    final protected static function sourceDir(): string
    {
        return dirname(__DIR__, 3).'/src';
    }

    /**
     * autoload.php 绝对路径（执行层需要它来解析框架类）.
     */
    final protected static function autoloadPath(): string
    {
        return dirname(__DIR__, 3).'/vendor/autoload.php';
    }

    final protected static function symbolIndex(): SymbolIndex
    {
        return self::$symbolIndex ??= new SymbolIndex(self::sourceDir());
    }

    final protected static function runner(): GuardrailRunner
    {
        return self::$runner ??= new GuardrailRunner(self::symbolIndex(), self::autoloadPath());
    }

    /**
     * 该模块的文档代码块必须全部通过校验.
     */
    public function testModuleDocumentationExamplesAreValid(): void
    {
        $problems = self::runner()->run(self::docsDir(), $this->module());

        $this->assertSame(
            [],
            $problems,
            sprintf(
                "模块 [%s] 的文档示例存在问题（共 %d 条）：\n%s",
                $this->module(),
                count($problems),
                implode("\n", array_slice($problems, 0, 30))
            )
        );
    }

    /**
     * 该模块必须至少校验了一个代码块——防止「因为全都跳过而变绿」.
     */
    public function testModuleHasCheckedExamples(): void
    {
        if (!in_array($this->module(), self::MODULES, true)) {
            $this->markTestSkipped('该测试类不对应具体模块，覆盖统计由 DocumentationCoverageTest 负责');
        }

        self::runner()->run(self::docsDir(), $this->module());
        $stats = self::runner()->getStats()[$this->module()] ?? null;

        $this->assertNotNull($stats, '模块统计缺失');
        $this->assertGreaterThan(
            0,
            $stats['checked'],
            sprintf('模块 [%s] 没有任何代码块被实际校验——防线形同虚设', $this->module())
        );
    }
}
