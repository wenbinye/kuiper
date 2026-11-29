<?php

declare(strict_types=1);

namespace kuiper\Documentation\Support;

use PhpParser\Node;
use PhpParser\NodeVisitorAbstract;

/**
 * 代码块符号收集器（php-parser Visitor）.
 *
 * 收集代码块里出现的全部「可校验符号」，供 {@see SnippetSymbolScanner} 汇总。
 * 这里只做**收集**，不做「是否合法」的判断——判断统一放在
 * {@see DocumentationVerifier}，保证「发现」与「判定」分离。
 *
 * 注意：这里**不使用** php-parser 的 NameResolver。NameResolver 会把
 * `#[GetMapping]` 这类未导入的短名改写成 `\GetMapping`，从而丢失「短名」
 * 这一消歧线索；而文档示例恰恰大量使用不带 use 语句的短名。
 */
final class SnippetSymbolCollector extends NodeVisitorAbstract
{
    /**
     * 被引用的类（完全限定名）.
     *
     * @var array<string, true>
     */
    public array $classes = [];

    /**
     * 被导入的函数：短名 => 完全限定名.
     *
     * @var array<string, string>
     */
    public array $functions = [];

    /**
     * 被导入的常量：短名 => 完全限定名.
     *
     * @var array<string, string>
     */
    public array $constants = [];

    /**
     * 静态方法调用.
     *
     * @var list<array{class: string, method: string, line: int}>
     */
    public array $staticCalls = [];

    /**
     * attribute 命名参数.
     *
     * @var list<array{attribute: string, parameter: string, line: int}>
     */
    public array $attributeArguments = [];

    /**
     * 同一个声明目标上重复出现的 attribute.
     *
     * @var list<array{attribute: string, line: int}>
     */
    public array $repeatedAttributes = [];

    /**
     * 实例化调用.
     *
     * @var list<array{class: string, line: int}>
     */
    public array $instantiations = [];

    /**
     * use 语句导入的类：短名 => 完全限定名.
     *
     * @var array<string, string>
     */
    private array $importedClasses = [];

    /**
     * 代码块内自己声明的类：短名 => 完全限定名.
     *
     * 代码块里定义的类会**遮蔽**框架里的同名类——
     * 例如文档示例自定义的 `TransactionManager` 与框架的
     * `kuiper\db\TransactionManager` 同名但 API 完全不同。
     *
     * @var array<string, string>
     */
    private array $declaredClasses = [];

    /**
     * 当前声明目标的标识（用于判定 attribute 是否重复）.
     */
    private string $currentTarget = '';

    /**
     * 各声明目标上出现的 attribute 次数.
     *
     * @var array<string, array<string, int>>
     */
    private array $attributeOccurrences = [];

    public function __construct(private readonly SymbolIndex $symbolIndex)
    {
    }

    public function enterNode(Node $node): ?int
    {
        if ($node instanceof Node\Stmt\Use_) {
            $this->collectUse($node);

            return null;
        }

        if ($node instanceof Node\Stmt\ClassLike) {
            // 进入新的类声明体，attribute 计数按新目标重置
            $this->currentTarget = 'class:'.$node->getLine();

            if ($node->name instanceof Node\Identifier) {
                $this->declaredClasses[$node->name->toString()] = $node->name->toString();
            }

            return null;
        }

        if ($node instanceof Node\Stmt\ClassMethod) {
            $this->currentTarget = 'method:'.$node->getLine();

            return null;
        }

        if ($node instanceof Node\Param) {
            // 构造器/方法的参数是彼此独立的声明目标：
            // 两个不同参数上标注同一个 attribute 不算「重复标注」
            $this->currentTarget = 'param:'.$node->getLine();

            return null;
        }

        if ($node instanceof Node\Stmt\Property) {
            $this->currentTarget = 'property:'.$node->getLine();

            return null;
        }

        if ($node instanceof Node\Stmt\Function_) {
            $this->currentTarget = 'function:'.$node->getLine();

            return null;
        }

        if ($node instanceof Node\Attribute) {
            $this->collectAttribute($node);

            return null;
        }

        if ($node instanceof Node\Expr\New_ && $node->class instanceof Node\Name) {
            $resolved = $this->resolveClassName($node->class);
            if (null !== $resolved) {
                $this->classes[$resolved] = true;
                $this->instantiations[] = ['class' => $resolved, 'line' => $node->getLine()];
            }

            return null;
        }

        if ($node instanceof Node\Expr\StaticCall && $node->class instanceof Node\Name) {
            $resolved = $this->resolveClassName($node->class);
            if (null !== $resolved && $node->name instanceof Node\Identifier) {
                $this->classes[$resolved] = true;
                $this->staticCalls[] = [
                    'class' => $resolved,
                    'method' => $node->name->toString(),
                    'line' => $node->getLine(),
                ];
            }

            return null;
        }

        if ($node instanceof Node\Expr\FuncCall && $node->name instanceof Node\Name) {
            $this->collectFuncCall($node);

            return null;
        }

        if ($node instanceof Node\Expr\ClassConstFetch && $node->class instanceof Node\Name) {
            $resolved = $this->resolveClassName($node->class);
            if (null !== $resolved) {
                $this->classes[$resolved] = true;
            }

            return null;
        }

        if ($node instanceof Node\Expr\ConstFetch) {
            $this->collectConstFetch($node);
        }

        return null;
    }

    /**
     * 处理 use 语句.
     */
    private function collectUse(Node\Stmt\Use_ $node): void
    {
        foreach ($node->uses as $use) {
            $fqcn = $use->name->toString();
            $alias = $use->alias?->toString() ?? $use->name->getLast();

            match ($node->type) {
                Node\Stmt\Use_::TYPE_FUNCTION => $this->functions[$alias] = $fqcn,
                Node\Stmt\Use_::TYPE_CONSTANT => $this->constants[$alias] = $fqcn,
                default => $this->importedClasses[$alias] = $fqcn,
            };

            if (Node\Stmt\Use_::TYPE_NORMAL === $node->type) {
                $this->classes[$fqcn] = true;
            }
        }
    }

    /**
     * 处理 attribute.
     */
    private function collectAttribute(Node\Attribute $node): void
    {
        $fqcn = $this->resolveClassName($node->name);
        if (null === $fqcn) {
            return;
        }

        $this->classes[$fqcn] = true;

        $occurrences = $this->attributeOccurrences[$this->currentTarget] ?? [];
        $occurrences[$fqcn] = ($occurrences[$fqcn] ?? 0) + 1;
        $this->attributeOccurrences[$this->currentTarget] = $occurrences;

        if ($occurrences[$fqcn] > 1) {
            $this->repeatedAttributes[] = ['attribute' => $fqcn, 'line' => $node->getLine()];
        }

        foreach ($node->args as $arg) {
            if ($arg->name instanceof Node\Identifier) {
                $this->attributeArguments[] = [
                    'attribute' => $fqcn,
                    'parameter' => $arg->name->toString(),
                    'line' => $node->getLine(),
                ];
            }
        }
    }

    /**
     * 处理函数调用.
     */
    private function collectFuncCall(Node\Expr\FuncCall $node): void
    {
        // 函数名可以是动态表达式（$fn(...)），此时无法静态判定
        if (!$node->name instanceof Node\Name) {
            return;
        }

        $name = $node->name->toString();

        // 已通过 use function 导入的短名
        if (isset($this->functions[$name])) {
            return;
        }

        // 完全限定的函数调用
        if (str_contains($name, '\\')) {
            $this->functions[$name] = $name;
        }
    }

    /**
     * 处理常量引用.
     */
    private function collectConstFetch(Node\Expr\ConstFetch $node): void
    {
        $name = $node->name->toString();

        if (isset($this->constants[$name])) {
            return;
        }

        if (str_contains($name, '\\')) {
            $this->constants[$name] = $name;
        }
    }

    /**
     * 把一个类名解析成可用于存在性检查的完全限定名.
     *
     * 解析顺序：
     * 1. 代码块内 `use` 导入的别名；
     * 2. 已经是完全限定名（以 `\` 开头）；
     * 3. 框架内唯一的同名类/attribute。
     *
     * 解析不出来时返回 null——此时**不代表**符号不存在，
     * 只是无法判定（例如文档里自定义的 `UserService`），交由调用方按「无法判定」处理。
     */
    private function resolveClassName(Node\Name $name): ?string
    {
        $raw = $name->toString();
        $shortName = $name->getLast();

        // 完全限定名优先：文档里同时出现 `use kuiper\swoole\coroutine\Coroutine;`
        // 与 `\Swoole\Coroutine::sleep()` 时，不能把后者错配到前者
        if (str_starts_with($raw, '\\') || $name->isFullyQualified()) {
            return ltrim($raw, '\\');
        }

        if (isset($this->importedClasses[$shortName])) {
            return $this->importedClasses[$shortName];
        }

        // 代码块内自己声明的类优先——它遮蔽框架里的同名类
        if (isset($this->declaredClasses[$shortName])) {
            return $this->declaredClasses[$shortName];
        }

        // 命名空间限定但非完全限定（如 App\service\UserService）：
        // 属于应用侧自定义类，框架无法判定，交由调用方按「不校验」处理
        if (str_contains($raw, '\\')) {
            return $raw;
        }

        return $this->symbolIndex->resolveAttribute($shortName)
            ?? $this->symbolIndex->resolveClass($shortName);
    }
}
