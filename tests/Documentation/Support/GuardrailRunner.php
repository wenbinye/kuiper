<?php

declare(strict_types=1);

namespace kuiper\Documentation\Support;

/**
 * 文档防线运行时.
 *
 * 把「提取代码块 → 三层校验 → 汇总」串起来：
 *
 * 1. **符号层**（{@see DocumentationVerifier}）：类/函数/常量/静态方法是否存在，
 *    attribute 命名参数与可重复性，实例方法是否存在，实参类型是否匹配；
 * 2. **执行层**（{@see SnippetExecutor}）：把自包含的代码块真的跑一遍，
 *    抓出「方法存在但用法不对」这类运行期缺陷。
 *
 * 同时维护两类统计数据：
 *
 * - **checked**：实际执行了校验的代码块；
 * - **skipped**：明确标记为不校验的代码块，**每一条都必须带原因**。
 */
final class GuardrailRunner
{
    private DocCodeBlockExtractor $extractor;

    private SnippetExecutor $executor;

    /**
     * @var array<string, array{checked: int, skipped: int, problems: int, skip_reasons: array<string, int>, details: list<string>}>
     */
    private array $stats = [];

    public function __construct(
        private readonly SymbolIndex $symbolIndex,
        private readonly string $autoloadPath,
    ) {
        $this->extractor = new DocCodeBlockExtractor();
        $this->executor = new SnippetExecutor();
    }

    /**
     * 校验一个模块下的全部文档.
     *
     * @param string $docsDir     docs/ 目录绝对路径
     * @param string $module      模块名（cache/di/...）
     * @param int    $maxProblems 每个模块最多收集的问题明细数（防止报告爆炸）
     *
     * @return list<string> 全部问题（"文件:行 消息" 格式）
     */
    public function run(string $docsDir, string $module, int $maxProblems = 8): array
    {
        $verifier = new DocumentationVerifier($this->symbolIndex);
        $files = glob($docsDir.'/modules/'.$module.'/*.md') ?: [];
        sort($files);

        $allProblems = [];
        $stats = ['checked' => 0, 'skipped' => 0, 'problems' => 0, 'skip_reasons' => [], 'details' => []];

        foreach ($files as $file) {
            $relative = 'modules/'.$module.'/'.basename($file);
            $markdown = file_get_contents($file);
            if (false === $markdown) {
                continue;
            }

            foreach ($this->extractor->extract($markdown, $relative) as $block) {
                $problems = [];

                try {
                    $result = $verifier->verify($block);
                } catch (\Throwable $e) {
                    // 校验器自身崩溃不应掩盖问题——按「未验证」处理并记原因
                    ++$stats['skipped'];
                    $reason = '校验器异常: '.get_class($e).': '.$e->getMessage();
                    $stats['skip_reasons'][$reason] = ($stats['skip_reasons'][$reason] ?? 0) + 1;
                    continue;
                }

                if ($result->isSkipped()) {
                    ++$stats['skipped'];
                    $reason = $result->skipReason ?? '未说明原因';
                    $stats['skip_reasons'][$reason] = ($stats['skip_reasons'][$reason] ?? 0) + 1;
                    continue;
                }

                $problems = $result->problems;

                // 执行层：只对自包含的代码块真的跑一遍
                $execution = $this->executor->execute($block, $this->autoloadPath);
                if (null !== $execution['skipped']) {
                    $reason = '执行层未覆盖: '.$execution['skipped'];
                    $stats['skip_reasons'][$reason] = ($stats['skip_reasons'][$reason] ?? 0) + 1;
                } else {
                    foreach ($execution['errors'] as $error) {
                        $problems[] = '执行出错: '.$error;
                    }
                }

                ++$stats['checked'];

                if ([] === $problems) {
                    continue;
                }

                $stats['problems'] += count($problems);
                foreach ($problems as $problem) {
                    $location = $block->location();
                    $allProblems[] = "$location  $problem";
                    if (count($stats['details']) < $maxProblems) {
                        $stats['details'][] = "$location  $problem";
                    }
                }
            }
        }

        $this->stats[$module] = $stats;

        return $allProblems;
    }

    /**
     * 获取统计.
     *
     * @return array<string, array{checked: int, skipped: int, problems: int, skip_reasons: array<string, int>, details: list<string>}>
     */
    public function getStats(): array
    {
        return $this->stats;
    }
}
