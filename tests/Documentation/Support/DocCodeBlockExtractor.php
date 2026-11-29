<?php

declare(strict_types=1);

namespace kuiper\Documentation\Support;

/**
 * 从 Markdown 中提取 PHP 代码块.
 *
 * 相比旧版 {@see \kuiper\Documentation\DocumentationTestBase::extractCodeBlocks()} 的改进：
 *
 * 1. 保留每个代码块在 Markdown 中的**起始行号**，断言失败时能直接定位到文档位置；
 * 2. 剥离代码块自带的 `<?php` / `?>` 标签（旧版只剥离开头、且对 `?>` 处理不完整）；
 * 3. 同时识别 ```php 与 ```php:title 两种围栏，**不会重复收录**带标题的块；
 * 4. 对空代码块直接跳过，避免产生「无意义的通过」。
 */
final class DocCodeBlockExtractor
{
    /**
     * 匹配 ```php 与 ```php:title 两种围栏.
     *
     * 捕获组（PREG_OFFSET_CAPTURE 下）：
     * 0 => [整段围栏文本, 起始偏移]
     * 1 => [标题（可为空串）, 偏移]
     * 2 => [代码正文, 偏移]
     */
    private const FENCE_PATTERN = '/^```php(?::([^\n]*))?\n(.*?)^```\s*$/ms';

    /**
     * 从 Markdown 内容中提取全部 PHP 代码块.
     *
     * @param string $markdown Markdown 全文
     * @param string $file     相对 docs/ 的文件路径，用于错误信息
     *
     * @return list<DocCodeBlock>
     */
    public function extract(string $markdown, string $file): array
    {
        $blocks = [];

        if (0 === preg_match_all(self::FENCE_PATTERN, $markdown, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return $blocks;
        }

        foreach ($matches as $match) {
            $wholeStart = (int) $match[0][1];
            // 围栏起始行：围栏之前换行符的数量 + 1
            $line = substr_count(substr($markdown, 0, $wholeStart), "\n") + 1;

            $title = trim($match[1][0]);
            $code = self::stripPhpTags($match[2][0]);

            if ('' !== $code) {
                $blocks[] = new DocCodeBlock($file, $line, $title, $code);
            }
        }

        return $blocks;
    }

    /**
     * 剥离代码块自带的 `<?php` 与 `?>` 标签.
     *
     * 文档里的代码块写法不统一：有的带 `<?php`，有的不带；
     * 这里统一处理，保证后续语法检查与符号扫描拿到的是同一形态的代码。
     */
    private static function stripPhpTags(string $code): string
    {
        $code = preg_replace('/^\s*<\?php\s*/', '', $code) ?? $code;
        $code = preg_replace('/\?>\s*$/', '', $code) ?? $code;

        return trim($code);
    }
}
