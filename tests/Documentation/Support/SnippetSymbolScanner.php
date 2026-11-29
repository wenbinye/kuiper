<?php

declare(strict_types=1);

namespace kuiper\Documentation\Support;

use PhpParser\Node;
use PhpParser\NodeTraverser;
use PhpParser\Parser;
use PhpParser\ParserFactory;

/**
 * 代码块符号扫描器.
 *
 * 对一个 PHP 代码块做静态分析，产出「代码块引用了哪些框架符号」的清单，
 * 供 {@see DocumentationVerifier} 逐项核对「这个符号在框架里是否真的存在」。
 *
 * 检查覆盖三类符号：
 *
 * 1. **类符号**：`use` 导入的类、`new X()`、`X::method()`、attribute 上的类；
 * 2. **函数符号**：普通函数调用与 `use function` 导入；
 * 3. **常量符号**：`X::CONST` 与全局常量。
 *
 * 其中 attribute 会额外做「命名参数名」校验——`#[RequestMapping(path: ...)]`
 * 这类错误在语法上完全合法，只有对照构造函数的形参名才能发现。
 */
final class SnippetSymbolScanner
{
    private Parser $parser;

    /**
     * 扫描结果.
     *
     * @var array<string, true>
     */
    public array $classes = [];

    /**
     * @var array<string, string> 短名 => 完全限定名
     */
    public array $functions = [];

    /**
     * @var array<string, string> 短名 => 完全限定名
     */
    public array $constants = [];

    /**
     * @var list<array{class: string, method: string, line: int}> 静态方法调用
     */
    public array $staticCalls = [];

    /**
     * @var list<array{attribute: string, parameter: string, line: int}> attribute 命名参数
     */
    public array $attributeArguments = [];

    /**
     * @var list<array{attribute: string, line: int}> 同一个 attribute 在同一目标上重复出现
     */
    public array $repeatedAttributes = [];

    /**
     * @var list<array{class: string, line: int}> 实例化调用
     */
    public array $instantiations = [];

    public function __construct(private readonly SymbolIndex $symbolIndex)
    {
        $this->parser = (new ParserFactory())->createForHostVersion();
    }

    /**
     * 扫描一个代码块.
     *
     * @param DocCodeBlock $block 代码块
     *
     * @return bool 是否成功解析（false 表示代码块语法不合法，调用方应报告语法错误）
     */
    public function scan(DocCodeBlock $block): bool
    {
        $ast = $this->parse($block->code);
        if (null === $ast) {
            return false;
        }

        $collector = new SnippetSymbolCollector($this->symbolIndex);
        $traverser = new NodeTraverser();
        $traverser->addVisitor($collector);
        $traverser->traverse($ast);

        $this->classes = $collector->classes;
        $this->functions = $collector->functions;
        $this->constants = $collector->constants;
        $this->staticCalls = $collector->staticCalls;
        $this->attributeArguments = $collector->attributeArguments;
        $this->repeatedAttributes = $collector->repeatedAttributes;
        $this->instantiations = $collector->instantiations;

        return true;
    }

    /**
     * 解析代码块.
     *
     * 文档里的代码块有三种形态：完整脚本、类体片段、表达式片段。
     * 这里按顺序尝试若干种包裹方式，尽量把片段也纳入检查；
     * 实在无法解析的返回 null，由调用方按「语法错误」报告。
     *
     * @return array<Node>|null
     */
    private function parse(string $code): ?array
    {
        $wrapped = [
            $code,
            "class __DocSnippetStub {\n".$code."\n}",
            "function __doc_snippet_fn() {\n".$code."\n}",
        ];

        foreach ($wrapped as $candidate) {
            try {
                $ast = $this->parser->parse("<?php\n".$candidate);
            } catch (\Throwable) {
                continue;
            }

            if (null !== $ast) {
                return $ast;
            }
        }

        return null;
    }
}
