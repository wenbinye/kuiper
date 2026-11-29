<?php

declare(strict_types=1);

namespace kuiper\Documentation;

use kuiper\Documentation\Support\DocumentationGuardrailTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * 文档防线的覆盖统计.
 *
 * 这个测试本身不校验示例是否正确（那由各模块的防线测试负责），
 * 它负责回答两个问题：
 *
 * 1. **10 个模块是否全部接入了防线**——防止将来新增模块时忘记接入，
 *    导致该模块的文档悄悄失去防线；
 * 2. **每个模块实际校验了多少代码块**——防止「因为全部被跳过而变绿」。
 *
 * 运行 `vendor/bin/phpunit tests/Documentation/DocumentationCoverageTest.php`
 * 可直接看到覆盖统计表。
 */
final class DocumentationCoverageTest extends DocumentationGuardrailTestCase
{
    protected function module(): string
    {
        // 该测试覆盖全部模块，具体职责由下面的数据提供器决定
        return 'coverage';
    }

    /**
     * 全部模块都必须有对应的防线测试类.
     *
     * @return iterable<string, array{string}>
     */
    public static function moduleProvider(): iterable
    {
        foreach (self::MODULES as $module) {
            yield $module => [$module];
        }
    }

    #[DataProvider('moduleProvider')]
    public function testModuleHasGuardrailTestClass(string $module): void
    {
        $class = sprintf(
            'kuiper\\Documentation\\%sDocumentationGuardrailTest',
            ucfirst($module)
        );

        $this->assertTrue(
            class_exists($class),
            sprintf('模块 [%s] 缺少防线测试类 %s', $module, $class)
        );
    }

    /**
     * 覆盖统计：每个模块校验了多少代码块、明确标记了多少块不校验及原因.
     */
    public function testCoverageStatistics(): void
    {
        $rows = [];
        $totalChecked = 0;
        $totalSkipped = 0;

        foreach (self::MODULES as $module) {
            self::runner()->run(self::docsDir(), $module);
            $stats = self::runner()->getStats()[$module] ?? null;

            $this->assertNotNull($stats, sprintf('模块 [%s] 未产生统计信息', $module));

            $rows[] = sprintf(
                '| %-11s | %5d | %5d | %5d | %s |',
                $module,
                $stats['checked'],
                $stats['skipped'],
                $stats['problems'],
                $this->formatReasons($stats['skip_reasons'])
            );

            $totalChecked += $stats['checked'];
            $totalSkipped += $stats['skipped'];

            $this->assertGreaterThan(
                0,
                $stats['checked'],
                sprintf('模块 [%s] 没有任何代码块被实际校验——防线形同虚设', $module)
            );
        }

        $this->assertGreaterThan(
            0,
            $totalChecked,
            '全部模块没有任何代码块被校验——防线形同虚设'
        );

        fwrite(STDERR, sprintf(
            "\n文档防线覆盖统计（共校验 %d 个代码块，明确标记 %d 个不校验）：\n%s\n",
            $totalChecked,
            $totalSkipped,
            implode("\n", $rows)
        ));
    }

    /**
     * 把跳过原因格式化成简短摘要.
     *
     * @param array<string, int> $reasons
     */
    private function formatReasons(array $reasons): string
    {
        if ([] === $reasons) {
            return '（全部已校验）';
        }

        // 按「归类」聚合，避免同一类原因因为命中不同正则分支而重复列出
        $categories = [];

        foreach ($reasons as $reason => $count) {
            $category = match (true) {
                str_contains($reason, 'namespace 声明') => '含 namespace 声明',
                str_contains($reason, '外部上下文') => '依赖外部上下文',
                str_contains($reason, '副作用') => '含外部依赖/副作用',
                str_contains($reason, '类/接口') => '声明类/接口（含并置对比）',
                str_contains($reason, '完整 PHP 片段') => '非完整 PHP 片段',
                str_contains($reason, '$this') => '使用 $this',
                str_contains($reason, '未定义变量') => '引用未定义变量',
                str_contains($reason, '故意抛异常') => '故意抛异常的演示',
                str_contains($reason, '视图模板') => '视图模板',
                str_contains($reason, '语法') => '语法/结构不完整',
                default => '其它',
            };

            $categories[$category] = ($categories[$category] ?? 0) + $count;
        }

        $parts = [];
        foreach ($categories as $category => $count) {
            $parts[] = sprintf('%s×%d', $category, $count);
        }

        return implode('，', $parts);
    }
}
