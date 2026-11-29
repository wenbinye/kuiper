<?php

declare(strict_types=1);

namespace kuiper\Documentation\Support;

/**
 * 框架符号索引.
 *
 * 提供「某个短名在框架里唯一对应哪个类」的能力——文档示例大量使用
 * 简短的 attribute 名（`#[GetMapping]`、`#[Bean]`），不带 use 语句，
 * 无法靠命名空间定位；本索引把框架内所有 attribute 按短名归拢，
 * 供 {@see SnippetSymbolCollector} 做消歧。
 *
 * 索引全部通过**静态解析源码文本**建立，不触发 autoload：
 * 在缺少 ext-redis / ext-swoole 的环境（如 `composer test:without-swoole`）
 * 下，autoload 某些类会直接抛 Error。
 */
final class SymbolIndex
{
    /**
     * 框架 attribute 短名 => 完全限定类名列表.
     *
     * @var array<string, list<string>>
     */
    private array $attributes = [];

    /**
     * 框架内所有类的短名 => 完全限定类名列表.
     *
     * @var array<string, list<string>>
     */
    private array $classes = [];

    /**
     * 类的父类型（extends / implements 的原始列表）.
     *
     * @var array<string, list<string>>
     */
    private array $parents = [];

    /**
     * 框架内所有接口的完全限定名.
     *
     * @var array<string, true>
     */
    private array $interfaces = [];

    /**
     * 接口 => 实现该接口的框架类列表.
     *
     * @var array<string, list<string>>
     */
    private array $implementations = [];

    /**
     * 已知 vendor 顶层命名空间，文档引用时按 vendor 规则校验存在性.
     *
     * 这些由 composer.lock 锁定版本，其 API 随依赖升级而变化——
     * 文档引用了已不存在的 vendor API 属于文档漂移，应当报错。
     *
     * @var list<string>
     */
    private const VENDOR_NAMESPACES = [
        'Carbon',
        'Composer',
        'CuyZ',
        'DI',
        'Laminas',
        'Monolog',
        'Nyholm',
        'OpenTelemetry',
        'Predis',
        'Psr',
        'Slim',
        'Symfony',
        'Twig',
    ];

    /**
     * PHP 扩展提供的顶层命名空间.
     *
     * 扩展的版本随运行环境变化（框架只在 composer.json 里 `suggest` ext-swoole，
     * 不锁定版本），同一份文档在 swoole 5.x 与 6.x 下引用的 API 并不相同。
     * 因此**不对扩展符号断言存在性**——那测的是运行环境，不是文档是否与框架一致。
     *
     * @var list<string>
     */
    private const EXTENSION_NAMESPACES = [
        'Redis',
        'Swoole',
    ];

    public function __construct(private readonly string $sourceDir)
    {
        $this->indexSource();
    }

    /**
     * 框架 attribute 短名对应的唯一类名；不唯一或不存在时返回 null.
     */
    public function resolveAttribute(string $shortName): ?string
    {
        return $this->unique($this->attributes, $shortName);
    }

    /**
     * 框架类短名对应的唯一类名；不唯一或不存在时返回 null.
     */
    public function resolveClass(string $shortName): ?string
    {
        return $this->unique($this->classes, $shortName);
    }

    /**
     * 某个接口的实现类列表.
     *
     * 含传递闭包：`class A extends B`，而 `B implements I` 时，A 也是 I 的实现者。
     *
     * @return list<string>
     */
    public function implementationsOf(string $interface): array
    {
        return $this->implementations[$interface] ?? [];
    }

    /**
     * 该命名空间是否属于已知 vendor（vendor 内部类允许存在但由 Composer 负责）.
     */
    public static function isVendorNamespace(string $fqcn): bool
    {
        $root = explode('\\', ltrim($fqcn, '\\'))[0];

        return in_array($root, self::VENDOR_NAMESPACES, true);
    }

    /**
     * 该符号是否由 PHP 扩展提供（版本随环境变化，不做存在性断言）.
     */
    public static function isExtensionNamespace(string $fqcn): bool
    {
        $root = explode('\\', ltrim($fqcn, '\\'))[0];

        return in_array($root, self::EXTENSION_NAMESPACES, true);
    }

    /**
     * 是否为框架自身命名空间（kuiper\ 前缀）.
     */
    public static function isFrameworkNamespace(string $fqcn): bool
    {
        return str_starts_with(ltrim($fqcn, '\\'), 'kuiper\\');
    }

    /**
     * @param array<string, list<string>> $bucket
     */
    private function unique(array $bucket, string $shortName): ?string
    {
        $matches = $bucket[$shortName] ?? [];

        return 1 === count($matches) ? $matches[0] : null;
    }

    /**
     * 扫描 src/ 建立类与 attribute 索引.
     */
    private function indexSource(): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->sourceDir, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || !$file->isFile() || 'php' !== $file->getExtension()) {
                continue;
            }

            $code = file_get_contents($file->getPathname());
            if (false === $code || !preg_match('/namespace\s+([^;]+);/', $code, $nsMatch)) {
                continue;
            }

            $namespace = trim($nsMatch[1]);

            if (!preg_match_all(
                '/^\s*(?:final\s+|abstract\s+|readonly\s+)*(class|interface|trait|enum)\s+(\w+)/m',
                $code,
                $classMatches,
                PREG_SET_ORDER
            )) {
                continue;
            }

            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($this->sourceDir)));
            $isAttribute = str_contains($relative, '/attribute/');

            foreach ($classMatches as $classMatch) {
                $kind = $classMatch[1];
                $shortName = $classMatch[2];
                $fqcn = $namespace.'\\'.$shortName;

                $this->classes[$shortName][] = $fqcn;

                if ('interface' === $kind) {
                    $this->interfaces[$fqcn] = true;
                }

                if ($isAttribute) {
                    $this->attributes[$shortName][] = $fqcn;
                }
            }

            $this->collectParents($code, $namespace);
        }

        $this->resolveImplementations();
    }

    /**
     * 从源码文本静态解析每个类的父类型（extends / implements）.
     */
    private function collectParents(string $code, string $namespace): void
    {
        if (!preg_match_all(
            '/^\s*(?:final\s+|abstract\s+|readonly\s+)*(?:class|interface|trait|enum)\s+(\w+)[^{]*?\b(?:implements|extends)\s+([^{]+)/m',
            $code,
            $matches,
            PREG_SET_ORDER
        )) {
            return;
        }

        // 文件里的 use 导入：短名 => 完全限定名
        $imports = $this->parseImports($code);

        foreach ($matches as $match) {
            $fqcn = $namespace.'\\'.$match[1];

            foreach (explode(',', $match[2]) as $parent) {
                $parent = trim($parent);
                $parent = ltrim($parent, '\\');
                if ('' === $parent) {
                    continue;
                }

                // 去掉泛型参数
                $parent = preg_replace('/<.*$/', '', $parent) ?? $parent;
                $parent = trim($parent);

                $this->parents[$fqcn][] = $this->resolveParentName($parent, $namespace, $imports);
            }
        }
    }

    /**
     * 取完全限定名的最后一段.
     */
    private function shortNameOf(string $fqcn): string
    {
        $position = strrpos($fqcn, '\\');

        return false === $position ? $fqcn : substr($fqcn, $position + 1);
    }

    /**
     * 解析文件里的 use 导入.
     *
     * @return array<string, string> 短名 => 完全限定名
     */
    private function parseImports(string $code): array
    {
        $imports = [];

        if (preg_match_all('/^\s*use\s+([^;]+);/m', $code, $matches)) {
            foreach ($matches[1] as $statement) {
                foreach (explode(',', $statement) as $entry) {
                    $entry = trim($entry);
                    if ('' === $entry) {
                        continue;
                    }

                    if (!preg_match('/^([\w\\\\]+)(?:\s+as\s+(\w+))?$/i', $entry, $aliasMatch)) {
                        continue;
                    }

                    $fqcn = $aliasMatch[1];
                    $alias = $aliasMatch[2] ?? $this->shortNameOf($fqcn);
                    $imports[$alias] = $fqcn;
                }
            }
        }

        return $imports;
    }

    /**
     * 解析父类型的完全限定名.
     *
     * PHP 的名字解析规则：不带 `\` 前缀的短名先查当前文件的 use 导入，
     * 再查当前命名空间，最后才是全局命名空间。
     *
     * @param array<string, string> $imports
     */
    private function resolveParentName(string $parent, string $namespace, array $imports): string
    {
        if (str_contains($parent, '\\')) {
            // 已经是命名空间限定的名字，但可能还需要走 use 导入的首段解析
            $first = explode('\\', $parent)[0];
            if (isset($imports[$first])) {
                $rest = substr($parent, strlen($first) + 1);

                return $imports[$first].('' === $rest ? '' : '\\'.$rest);
            }

            return $parent;
        }

        // 短名：优先 use 导入，其次当前命名空间
        if (isset($imports[$parent])) {
            return $imports[$parent];
        }

        return $namespace.'\\'.$parent;
    }

    /**
     * 解析「接口 => 实现类」映射（含传递闭包）.
     *
     * 实现类可能只写了 `extends ReflectionType`，而接口是父类实现的
     * （`abstract class ReflectionType implements ReflectionTypeInterface`），
     * 因此需要沿继承链**向上**传递，把路径上出现的每个接口都算作
     * 当前类的实现接口。
     */
    private function resolveImplementations(): void
    {
        foreach (array_keys($this->parents) as $class) {
            $visited = [];
            $queue = [$class];

            while ([] !== $queue) {
                $current = array_pop($queue);

                foreach ($this->parents[$current] ?? [] as $parent) {
                    if (isset($visited[$parent])) {
                        continue;
                    }
                    $visited[$parent] = true;

                    $queue[] = $parent;

                    // 祖先链上的每个接口，当前类都是它的实现者
                    if (isset($this->interfaces[$parent])) {
                        $this->implementations[$parent][] = $class;
                    }
                }
            }
        }
    }
}
