<?php

declare(strict_types=1);

namespace kuiper\Documentation\Support;

use PhpParser\Node;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;

/**
 * 代码块变量类型推断器.
 *
 * 文档示例里大量出现「实例方法调用」（`$builder->componentScanExclude(...)`、
 * `$docBlock->getParameterType('id')`），只做「符号是否存在」的检查抓不到它们——
 * 因为这些方法名本身是存在的，只是**接收者类型不对**或**方法在这个类上不存在**。
 *
 * 本推断器做三件事：
 *
 * 1. 记录 `$var = new X()` / `$var = X::m()` / `$var = $obj->m()` 推出的变量类型；
 * 2. 用框架真实类的反射信息校验 `$var->method()` 是否真的存在；
 * 3. 对字面量实参做类型核对（例如把数组传给 `string` 形参——这正是审核报告里
 *    `componentScanExclude()` 的 blocker）。
 *
 * 推断能力有限（不做完整数据流分析），因此**推断不出类型时不报错**，
 * 只在能确定类型时给出断言——宁可漏报，不可误报。
 */
final class SnippetTypeInferrer
{
    /**
     * 变量名 => 完全限定类名.
     *
     * @var array<string, string>
     */
    private array $variableTypes = [];

    /**
     * 实例方法调用.
     *
     * @var list<array{receiver: string, class: string, method: string, line: int, args: list<array{type: string, value: mixed}|null>}>
     */
    public array $methodCalls = [];

    /**
     * 静态方法调用（含实参信息）.
     *
     * @var list<array{class: string, method: string, line: int, args: list<array{type: string, value: mixed}|null>}>
     */
    public array $staticCalls = [];

    /**
     * 实例化调用（含实参信息）.
     *
     * @var list<array{class: string, line: int, args: list<array{type: string, value: mixed}|null>}>
     */
    public array $instantiations = [];

    /**
     * 构造函数调用（含实参信息）.
     *
     * @var list<array{class: string, line: int, args: list<array{type: string, value: mixed}|null>}>
     */
    public array $constructorCalls = [];

    /**
     * 推断出的变量类型，用于诊断输出.
     *
     * @var array<string, string>
     */
    public array $inferredTypes = [];

    public function __construct(private readonly SymbolIndex $symbolIndex)
    {
    }

    /**
     * 扫描代码块，产出方法调用清单.
     */
    public function infer(DocCodeBlock $block): void
    {
        $ast = $this->parse($block->code);
        if (null === $ast) {
            return;
        }

        $collector = new TypeInferenceCollector($this, $this->symbolIndex);
        $traverser = new NodeTraverser();
        $traverser->addVisitor($collector);
        $traverser->traverse($ast);

        $this->inferredTypes = $this->variableTypes;
    }

    /**
     * 记录一个变量的类型.
     */
    public function setVariableType(string $variable, string $class): void
    {
        $this->variableTypes[$variable] = $class;
    }

    /**
     * 查变量类型；未知返回 null.
     */
    public function variableType(string $variable): ?string
    {
        return $this->variableTypes[$variable] ?? null;
    }

    /**
     * 解析代码块（失败返回 null，表示无法做类型推断）.
     *
     * @return array<Node>|null
     */
    private function parse(string $code): ?array
    {
        $parser = (new \PhpParser\ParserFactory())->createForHostVersion();
        $wrapped = [
            $code,
            "class __DocSnippetStub {\n".$code."\n}",
            "function __doc_snippet_fn() {\n".$code."\n}",
        ];

        foreach ($wrapped as $candidate) {
            try {
                $ast = $parser->parse("<?php\n".$candidate);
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

/**
 * 类型推断 Visitor.
 *
 * @internal
 */
final class TypeInferenceCollector extends NodeVisitorAbstract
{
    /**
     * @var array<string, string> use 导入的类：短名 => 完全限定名
     */
    private array $importedClasses = [];

    /**
     * @var array<string, string> 代码块内自己声明的类：短名 => 完全限定名
     */
    private array $declaredClasses = [];

    public function __construct(
        private readonly SnippetTypeInferrer $inferrer,
        private readonly SymbolIndex $symbolIndex,
    ) {
    }

    public function enterNode(Node $node): ?int
    {
        if ($node instanceof Node\Stmt\Use_ && Node\Stmt\Use_::TYPE_NORMAL === $node->type) {
            foreach ($node->uses as $use) {
                $this->importedClasses[$use->alias?->toString() ?? $use->name->getLast()] = $use->name->toString();
            }

            return null;
        }

        if ($node instanceof Node\Stmt\ClassLike && $node->name instanceof Node\Identifier) {
            // 代码块内自己声明的类会遮蔽框架里的同名类
            $this->declaredClasses[$node->name->toString()] = $node->name->toString();

            return null;
        }

        if ($node instanceof Node\Expr\Assign) {
            $this->handleAssign($node);

            return null;
        }

        if ($node instanceof Node\Expr\MethodCall) {
            $this->handleMethodCall($node);

            return null;
        }

        if ($node instanceof Node\Expr\StaticCall) {
            $this->handleStaticCall($node);

            return null;
        }

        if ($node instanceof Node\Expr\New_) {
            $this->handleNew($node);

            return null;
        }

        return null;
    }

    /**
     * 处理赋值语句，推断右侧类型.
     */
    private function handleAssign(Node\Expr\Assign $node): void
    {
        if (!$node->var instanceof Node\Expr\Variable || !is_string($node->var->name)) {
            return;
        }

        $type = $this->inferExprType($node->expr);
        if (null !== $type) {
            $this->inferrer->setVariableType($node->var->name, $type);
        }
    }

    /**
     * 推断一个表达式的类型.
     */
    private function inferExprType(Node\Expr $expr): ?string
    {
        if ($expr instanceof Node\Expr\New_ && $expr->class instanceof Node\Name) {
            return $this->resolveClassName($expr->class);
        }

        if ($expr instanceof Node\Expr\StaticCall && $expr->class instanceof Node\Name) {
            $class = $this->resolveClassName($expr->class);
            if (null === $class || !$expr->name instanceof Node\Identifier) {
                return null;
            }

            return $this->methodReturnType($class, $expr->name->toString());
        }

        if ($expr instanceof Node\Expr\MethodCall) {
            $receiver = $this->receiverType($expr->var);
            if (null === $receiver || !$expr->name instanceof Node\Identifier) {
                return null;
            }

            return $this->methodReturnType($receiver, $expr->name->toString());
        }

        return null;
    }

    /**
     * 处理实例方法调用.
     */
    private function handleMethodCall(Node\Expr\MethodCall $node): void
    {
        if (!$node->name instanceof Node\Identifier) {
            return;
        }

        $receiver = $this->receiverType($node->var);
        if (null === $receiver) {
            return;
        }

        $this->inferrer->methodCalls[] = [
            'receiver' => $this->describeReceiver($node->var),
            'class' => $receiver,
            'method' => $node->name->toString(),
            'line' => $node->getLine(),
            'args' => $this->literalArgs($node->args),
        ];
    }

    /**
     * 处理静态方法调用.
     */
    private function handleStaticCall(Node\Expr\StaticCall $node): void
    {
        if (!$node->class instanceof Node\Name || !$node->name instanceof Node\Identifier) {
            return;
        }

        $class = $this->resolveClassName($node->class);
        if (null === $class) {
            return;
        }

        $this->inferrer->staticCalls[] = [
            'class' => $class,
            'method' => $node->name->toString(),
            'line' => $node->getLine(),
            'args' => $this->literalArgs($node->args),
        ];
    }

    /**
     * 处理实例化.
     */
    private function handleNew(Node\Expr\New_ $node): void
    {
        if (!$node->class instanceof Node\Name) {
            return;
        }

        $class = $this->resolveClassName($node->class);
        if (null === $class) {
            return;
        }

        $this->inferrer->instantiations[] = [
            'class' => $class,
            'line' => $node->getLine(),
            'args' => $this->literalArgs($node->args),
        ];
    }

    /**
     * 求接收者的类型.
     */
    private function receiverType(Node\Expr $expr): ?string
    {
        if ($expr instanceof Node\Expr\Variable && is_string($expr->name)) {
            return $this->inferrer->variableType($expr->name);
        }

        if ($expr instanceof Node\Expr\New_ && $expr->class instanceof Node\Name) {
            return $this->resolveClassName($expr->class);
        }

        if ($expr instanceof Node\Expr\MethodCall) {
            $receiver = $this->receiverType($expr->var);
            if (null === $receiver || !$expr->name instanceof Node\Identifier) {
                return null;
            }

            return $this->methodReturnType($receiver, $expr->name->toString());
        }

        if ($expr instanceof Node\Expr\PropertyFetch && $expr->var instanceof Node\Expr\Variable) {
            return null;
        }

        return null;
    }

    /**
     * 描述接收者，用于诊断信息.
     */
    private function describeReceiver(Node\Expr $expr): string
    {
        if ($expr instanceof Node\Expr\Variable && is_string($expr->name)) {
            return '$'.$expr->name;
        }

        if ($expr instanceof Node\Expr\New_ && $expr->class instanceof Node\Name) {
            return 'new '.$expr->class->toString();
        }

        if ($expr instanceof Node\Expr\MethodCall && $expr->name instanceof Node\Identifier) {
            return '->'.$expr->name->toString().'()';
        }

        return '表达式';
    }

    /**
     * 用框架真实类的反射信息求方法返回类型.
     */
    private function methodReturnType(string $class, string $method): ?string
    {
        if (!class_exists($class) && !interface_exists($class)) {
            return null;
        }

        try {
            $reflection = new \ReflectionMethod($class, $method);
        } catch (\ReflectionException) {
            return null;
        }

        $returnType = $reflection->getReturnType();
        if (!$returnType instanceof \ReflectionNamedType || $returnType->isBuiltin()) {
            return null;
        }

        return $returnType->getName();
    }

    /**
     * 提取字面量实参.
     *
     * **保留参数位置**：无法判定类型的参数以 null 占位，
     * 否则后续按位置比对形参时会错位（把第 2 个实参当成第 1 个）。
     *
     * @param array<Node\Arg|Node\ArgPlaceholder|Node\VariadicPlaceholder> $args
     *
     * @return list<array{type: string, value: mixed}|null>
     */
    private function literalArgs(array $args): array
    {
        $result = [];

        foreach ($args as $arg) {
            if (!$arg instanceof Node\Arg) {
                $result[] = null;
                continue;
            }

            $result[] = self::literalType($arg->value);
        }

        return $result;
    }

    /**
     * 判断表达式是不是可判定类型的字面量.
     *
     * @return array{type: string, value: mixed}|null
     */
    public static function literalType(Node\Expr $expr): ?array
    {
        if ($expr instanceof Node\Expr\Array_) {
            return ['type' => 'array', 'value' => null];
        }

        if ($expr instanceof Node\Scalar\String_) {
            return ['type' => 'string', 'value' => $expr->value];
        }

        if ($expr instanceof Node\Scalar\Int_) {
            return ['type' => 'int', 'value' => $expr->value];
        }

        if ($expr instanceof Node\Scalar\Float_) {
            return ['type' => 'float', 'value' => $expr->value];
        }

        if ($expr instanceof Node\Expr\ConstFetch && in_array(strtolower($expr->name->toString()), ['true', 'false'], true)) {
            return ['type' => 'bool', 'value' => null];
        }

        if ($expr instanceof Node\Expr\ConstFetch && 'null' === strtolower($expr->name->toString())) {
            return ['type' => 'null', 'value' => null];
        }

        return null;
    }

    /**
     * 解析类名到完全限定名.
     */
    private function resolveClassName(Node\Name $name): ?string
    {
        $raw = $name->toString();
        $shortName = $name->getLast();

        // 完全限定名优先，避免与 use 别名错配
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

        // 没有 use 导入时，按框架内唯一的同名类消歧——
        // 文档示例大量使用不带 use 语句的短名。
        return $this->symbolIndex->resolveAttribute($shortName)
            ?? $this->symbolIndex->resolveClass($shortName);
    }
}
