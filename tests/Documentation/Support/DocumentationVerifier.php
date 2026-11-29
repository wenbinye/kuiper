<?php

declare(strict_types=1);

namespace kuiper\Documentation\Support;

/**
 * 文档代码块验证器.
 *
 * 对单个代码块执行三类检查并产出问题清单：
 *
 * 1. **语法**——代码块能否被 PHP 解析（`php -l` 的等价物，但更快且能定位行号）；
 * 2. **符号存在性**——代码块引用的类/函数/常量/静态方法在框架里是否真实存在；
 * 3. **调用合法性**——attribute 命名参数是否与构造函数的形参名一致、
 *    attribute 是否可重复、实例方法是否存在于推断出的接收者类型上、
 *    实参类型是否与形参类型匹配。
 *
 * 设计原则：**宁可漏报，不可误报**。凡是无法确定的情形（例如文档自定义的
 * `UserService` 这类应用侧类名），一律跳过而不是报错。
 */
final class DocumentationVerifier
{
    private SnippetSymbolScanner $scanner;

    public function __construct(private readonly SymbolIndex $symbolIndex)
    {
        $this->scanner = new SnippetSymbolScanner($symbolIndex);
    }

    /**
     * 验证一个代码块.
     */
    public function verify(DocCodeBlock $block): VerificationResult
    {
        if (!$this->scanner->scan($block)) {
            return VerificationResult::skipped('代码块不是完整 PHP 片段（独立成段无法解析）');
        }

        $problems = array_merge(
            $this->verifyClasses(),
            $this->verifyStaticCalls(),
            $this->verifyAttributes(),
            $this->verifyInstanceCalls($block)
        );

        return VerificationResult::checked($problems);
    }

    /**
     * 校验类符号是否存在.
     *
     * 只对「应当由框架或 vendor 提供」的类断言存在性：
     *
     * - `kuiper\*` —— 框架自身，缺失即文档错误；
     * - 已知 vendor 顶层命名空间（`DI`、`Psr`、`Slim` 等）—— 由 Composer 提供；
     * - 明确的单字母/短根命名空间（`App\*`、`tests\*`）—— **应用侧自定义类**，
     *   框架无从判定，按「不校验」处理。
     *
     * @return list<string>
     */
    private function verifyClasses(): array
    {
        $problems = [];

        foreach (array_keys($this->scanner->classes) as $fqcn) {
            if ($this->symbolExists($fqcn) || !$this->isVerifiable($fqcn)) {
                continue;
            }

            $problems[] = sprintf('引用的类不存在: %s', $fqcn);
        }

        return $problems;
    }

    /**
     * 该类是否属于「应当存在」的范畴.
     *
     * 只有两类名字可以断言存在性：
     *
     * - `kuiper\*` —— 框架自身，缺失即文档错误；
     * - 已知 vendor 顶层命名空间（`DI`、`Psr`、`Slim` 等）—— 由 Composer 提供，
     *   版本随 composer.lock 锁定，其 API 变化属于文档漂移。
     *
     * PHP 扩展提供的符号（`Swoole\*`、`Redis`）**不做断言**——扩展版本随运行环境
     * 变化，测的是环境而非文档。其余名字（`App\*`、`tests\*` 等）是应用侧自定义类，
     * 框架无从判定，同样按「不校验」处理。
     */
    private function isVerifiable(string $fqcn): bool
    {
        if (SymbolIndex::isFrameworkNamespace($fqcn)) {
            return true;
        }

        return SymbolIndex::isVendorNamespace($fqcn);
    }

    /**
     * 校验静态方法调用.
     *
     * @return list<string>
     */
    private function verifyStaticCalls(): array
    {
        $problems = [];

        foreach ($this->scanner->staticCalls as $call) {
            if (!$this->symbolExists($call['class'])) {
                // 类不存在的问题已由 verifyClasses 报告
                continue;
            }

            if (!$this->methodExists($call['class'], $call['method'])) {
                $problems[] = sprintf(
                    '静态方法不存在: %s::%s()',
                    $call['class'],
                    $call['method']
                );
            }
        }

        return $problems;
    }

    /**
     * 校验 attribute：命名参数名、可重复性.
     *
     * @return list<string>
     */
    private function verifyAttributes(): array
    {
        $problems = [];

        foreach ($this->scanner->attributeArguments as $argument) {
            $class = $argument['attribute'];
            if (!class_exists($class)) {
                continue;
            }

            $reflection = new \ReflectionClass($class);
            if ([] === $reflection->getAttributes(\Attribute::class)) {
                continue;
            }

            $constructor = $reflection->getConstructor();
            if (null === $constructor) {
                continue;
            }

            $parameterNames = array_map(
                static fn (\ReflectionParameter $parameter): string => $parameter->getName(),
                $constructor->getParameters()
            );

            if (!in_array($argument['parameter'], $parameterNames, true)) {
                $problems[] = sprintf(
                    'attribute 命名参数 %s 不存在: %s(...%s: ...)，实际参数为 %s',
                    $argument['attribute'],
                    $argument['attribute'],
                    $argument['parameter'],
                    implode(', ', $parameterNames)
                );
            }
        }

        foreach ($this->scanner->repeatedAttributes as $repeated) {
            $class = $repeated['attribute'];
            if (!class_exists($class)) {
                continue;
            }

            $reflection = new \ReflectionClass($class);
            $attributeMeta = $reflection->getAttributes(\Attribute::class)[0] ?? null;
            if (null === $attributeMeta) {
                continue;
            }

            /** @var \Attribute $instance */
            $instance = $attributeMeta->newInstance();
            if ($instance->flags & \Attribute::IS_REPEATABLE) {
                continue;
            }

            $problems[] = sprintf(
                'attribute 不可重复使用: %s（源码未声明 IS_REPEATABLE，重复使用会抛 Error）',
                $class
            );
        }

        return $problems;
    }

    /**
     * 校验实例方法调用（依赖类型推断）.
     *
     * @return list<string>
     */
    private function verifyInstanceCalls(DocCodeBlock $block): array
    {
        $problems = [];

        $inferrer = new SnippetTypeInferrer($this->symbolIndex);
        $inferrer->infer($block);

        foreach ($inferrer->methodCalls as $call) {
            if (!$this->symbolExists($call['class'])) {
                continue;
            }

            if (!$this->methodExists($call['class'], $call['method'])) {
                $problems[] = sprintf(
                    '实例方法不存在: %s->%s()（接收者 %s 的类型为 %s）',
                    $call['class'],
                    $call['method'],
                    $call['receiver'],
                    $call['class']
                );

                continue;
            }

            $problems = array_merge($problems, $this->verifyArgumentTypes(
                $call['class'],
                $call['method'],
                $call['args'],
                sprintf('%s->%s()', $call['class'], $call['method'])
            ));
        }

        foreach ($inferrer->staticCalls as $call) {
            if (!$this->symbolExists($call['class']) || !$this->methodExists($call['class'], $call['method'])) {
                continue;
            }

            $problems = array_merge($problems, $this->verifyArgumentTypes(
                $call['class'],
                $call['method'],
                $call['args'],
                sprintf('%s::%s()', $call['class'], $call['method'])
            ));
        }

        foreach ($inferrer->constructorCalls as $call) {
            if (!$this->symbolExists($call['class'])) {
                continue;
            }

            $problems = array_merge($problems, $this->verifyArgumentTypes(
                $call['class'],
                '__construct',
                $call['args'],
                sprintf('new %s()', $call['class'])
            ));
        }

        return $problems;
    }

    /**
     * 校验实参类型与形参类型是否匹配.
     *
     * 只在形参是**内置标量类型**且实参是**可判定类型的字面量**时才判断，
     * 避免对复杂类型（联合类型、可空类型、类类型）产生误报。
     *
     * @param list<array{type: string, value: mixed}|null> $args
     *
     * @return list<string>
     */
    private function verifyArgumentTypes(string $class, string $method, array $args, string $label): array
    {
        if ([] === $args) {
            return [];
        }

        try {
            $reflection = new \ReflectionMethod($class, $method);
        } catch (\ReflectionException) {
            return [];
        }

        $parameters = $reflection->getParameters();
        if ([] === $parameters) {
            return [];
        }

        $problems = [];

        foreach ($args as $index => $argument) {
            if (null === $argument) {
                // 该位置的实参无法判定类型，跳过
                continue;
            }

            if (!isset($parameters[$index])) {
                // 参数个数超出：由 PHP 自身在运行时报错，这里不重复报告
                continue;
            }

            $parameter = $parameters[$index];
            $type = $parameter->getType();

            if (!$type instanceof \ReflectionNamedType || !$type->isBuiltin()) {
                continue;
            }

            $expected = $type->getName();
            $actual = $argument['type'];

            if ($this->typeMatches($expected, $actual, $type->allowsNull())) {
                continue;
            }

            $problems[] = sprintf(
                '%s 的第 %d 个参数类型不匹配: 期望 %s，实际传入 %s',
                $label,
                $index + 1,
                $expected,
                $actual
            );
        }

        return $problems;
    }

    /**
     * 判断实参类型是否满足形参类型.
     */
    private function typeMatches(string $expected, string $actual, bool $allowsNull): bool
    {
        if ('null' === $actual) {
            return $allowsNull || 'mixed' === $expected;
        }

        if ('mixed' === $expected) {
            return true;
        }

        if ('array' === $expected) {
            return 'array' === $actual;
        }

        if ('iterable' === $expected) {
            return 'array' === $actual;
        }

        if ('string' === $expected) {
            return 'string' === $actual;
        }

        if ('int' === $expected) {
            // PHP 在非严格模式下允许 int 传给 string，此处不视为错误
            return in_array($actual, ['int', 'float'], true);
        }

        if ('float' === $expected) {
            return in_array($actual, ['int', 'float'], true);
        }

        if ('bool' === $expected) {
            return in_array($actual, ['bool', 'int'], true);
        }

        if ('callable' === $expected || 'object' === $expected) {
            return false;
        }

        return true;
    }

    /**
     * 类/接口/trait/枚举/函数是否存在.
     */
    private function symbolExists(string $fqcn): bool
    {
        return class_exists($fqcn)
            || interface_exists($fqcn)
            || trait_exists($fqcn)
            || enum_exists($fqcn)
            || function_exists($fqcn);
    }

    /**
     * 方法是否存在于类或接口上.
     *
     * 当接收者的静态类型是**接口**时，只要该接口的**任一框架实现类**上
     * 存在同名方法即视为合法——PHP 运行期按实际对象类型解析方法，
     * 接口未声明方法并不代表调用会失败（例如 `ReflectionTypeInterface`
     * 未声明 `getValueType()`，但 `MapType` 实现了它）。
     *
     * PHP 扩展提供的类（Swoole 等）不做方法断言——扩展版本随环境变化。
     */
    private function methodExists(string $class, string $method): bool
    {
        if (SymbolIndex::isExtensionNamespace($class)) {
            return true;
        }

        if (method_exists($class, $method)) {
            return true;
        }

        if (!interface_exists($class)) {
            return false;
        }

        foreach ($this->symbolIndex->implementationsOf($class) as $implementation) {
            if (method_exists($implementation, $method)) {
                return true;
            }
        }

        return false;
    }
}
