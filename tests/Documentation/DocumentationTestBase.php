<?php

declare(strict_types=1);

namespace kuiper\Documentation;

use kuiper\TestCase;

abstract class DocumentationTestBase extends TestCase
{
    /**
     * 从 Markdown 文件提取 PHP 代码块.
     *
     * @param string $markdownFile Markdown 文件路径
     *
     * @return array<string, string> 代码块名称到代码的映射
     */
    protected static function extractCodeBlocks(string $markdownFile): array
    {
        if (!file_exists($markdownFile)) {
            return [];
        }

        $markdown = file_get_contents($markdownFile);
        $blocks = [];

        // 匹配 ```php ... ``` 代码块
        if (preg_match_all('/```php\n(.*?)\n```/s', $markdown, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $index => $match) {
                $code = self::normalizeCode($match[1]);
                $blocks["block_{$index}"] = $code;
            }
        }

        // 匹配带有标题的代码块 ```php:title
        if (preg_match_all('/```php:([^\n]+)\n(.*?)\n```/s', $markdown, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $title = trim($match[1]);
                $code = self::normalizeCode($match[2]);
                $blocks[$title] = $code;
            }
        }

        return $blocks;
    }

    /**
     * 标准化代码（去除多余空格）.
     */
    private static function normalizeCode(string $code): string
    {
        // 去除每行首尾空格
        $lines = array_map('trim', explode("\n", $code));
        // 去除空行
        $lines = array_filter($lines, fn ($line) => '' !== $line);

        return implode("\n", $lines);
    }

    /**
     * 执行代码示例（在隔离环境中）.
     *
     * @param string $code      要执行的代码
     * @param array  $variables 预定义变量
     *
     * @return mixed 代码执行结果
     */
    protected function executeCode(string $code, array $variables = []): mixed
    {
        // 提取变量到当前作用域
        foreach ($variables as $name => $value) {
            $$name = $value;
        }

        // 使用 eval 执行代码
        // 注意：生产环境中应考虑使用更安全的方式
        try {
            return eval($code);
        } catch (\Throwable $e) {
            $this->fail("代码执行失败: {$e->getMessage()}\n代码:\n{$code}");
        }
    }

    /**
     * 验证代码示例不包含语法错误.
     *
     * @param string $code 要验证的代码
     */
    protected function assertValidSyntax(string $code): void
    {
        // 使用 php -l 验证语法
        // 文档中的代码块可能自带 <?php 开头，避免重复添加
        $code = preg_replace('/^\s*<\?php\s*/', '', $code) ?? $code;
        $code = preg_replace('/\?>\s*$/', '', $code) ?? $code;

        $tempFile = tempnam(sys_get_temp_dir(), 'doc_test_');
        file_put_contents($tempFile, "<?php\n".$code);

        $output = [];
        $returnCode = 0;
        exec('php -l '.escapeshellarg($tempFile).' 2>&1', $output, $returnCode);

        unlink($tempFile);

        $this->assertSame(0, $returnCode, '代码包含语法错误: '.implode("\n", $output));
    }

    /**
     * 获取文档文件路径.
     *
     * @param string $relativePath 相对于 docs/ 目录的路径
     *
     * @return string 文档文件的绝对路径
     */
    protected function getDocsPath(string $relativePath): string
    {
        $basePath = dirname(__DIR__, 2); // 项目根目录

        return $basePath.'/docs/'.ltrim($relativePath, '/');
    }
}
