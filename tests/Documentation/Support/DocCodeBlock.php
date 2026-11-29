<?php

declare(strict_types=1);

namespace kuiper\Documentation\Support;

/**
 * 文档中的一个 PHP 代码块.
 *
 * 该对象不可变，只承载「从 Markdown 中抽出来的原始代码」这一事实，
 * 不做任何解析判断——解析由 {@see PhpSnippetAnalyzer} 负责。
 */
final class DocCodeBlock
{
    /**
     * @param string $file  相对 docs/ 的文件路径，例如 modules/di/bean-definition.md
     * @param int    $line  代码块起始行（Markdown 文件内的 1 基行号）
     * @param string $title 代码块标题（```php:title 形式），无标题时为空字符串
     * @param string $code  去掉围栏与 `<?php` 标签后的代码正文
     */
    public function __construct(
        public readonly string $file,
        public readonly int $line,
        public readonly string $title,
        public readonly string $code,
    ) {
    }

    /**
     * 人类可读的位置描述，用于断言失败信息.
     */
    public function location(): string
    {
        $title = '' === $this->title ? '' : " [{$this->title}]";

        return "{$this->file}:{$this->line}{$title}";
    }
}
