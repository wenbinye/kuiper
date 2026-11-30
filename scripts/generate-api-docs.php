#!/usr/bin/env php
<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use PHPStan\PhpDocParser\Lexer\Lexer;
use PHPStan\PhpDocParser\Parser\PhpDocParser;
use PHPStan\PhpDocParser\Parser\TypeParser;
use PHPStan\PhpDocParser\Parser\ConstExprParser;
use PHPStan\PhpDocParser\ParserConfig;
use PHPStan\PhpDocParser\Parser\TokenIterator;

/**
 * API 文档生成器
 */
class ApiDocGenerator
{
    private Lexer $lexer;
    private PhpDocParser $phpDocParser;

    public function __construct()
    {
        $config = new ParserConfig(usedAttributes: []);
        $this->lexer = new Lexer($config);
        $constExprParser = new ConstExprParser($config);
        $typeParser = new TypeParser($config, $constExprParser);
        $this->phpDocParser = new PhpDocParser($config, $typeParser, $constExprParser);
    }

    /**
     * 生成所有 API 文档
     */
    public function generate(): void
    {
        echo "生成 API 文档...\n";

        // 生成属性文档
        $this->generateAttributesDoc();

        // 生成接口文档
        $this->generateInterfacesDoc();

        echo "API 文档生成完成！\n";
    }

    /**
     * 生成属性参考文档
     */
    private function generateAttributesDoc(): void
    {
        echo "生成属性文档...\n";

        $attributes = [
            // DI 属性
            'kuiper\\di\\attribute\\Service',
            'kuiper\\di\\attribute\\Component',
            'kuiper\\di\\attribute\\Configuration',
            'kuiper\\di\\attribute\\Bean',

            // Web 属性
            'kuiper\\web\\attribute\\Controller',
            'kuiper\\web\\attribute\\GetMapping',
            'kuiper\\web\\attribute\\PostMapping',
            'kuiper\\web\\attribute\\PutMapping',
            'kuiper\\web\\attribute\\DeleteMapping',
            'kuiper\\web\\attribute\\PatchMapping',
            'kuiper\\web\\attribute\\RequestMapping',
        ];

        $content = "# 属性参考\n\n";
        $content .= "> 本文档由脚本自动生成，请勿手动编辑\n\n";
        $content .= "Kuiper 框架使用 PHP 8 Attribute（属性）进行声明式配置。\n\n";
        $content .= "## 目录\n\n";

        $sections = [
            'di' => ['title' => '依赖注入属性', 'attributes' => []],
            'web' => ['title' => 'Web 框架属性', 'attributes' => []],
        ];

        foreach ($attributes as $className) {
            if (!class_exists($className)) {
                echo "警告: 类 {$className} 不存在，跳过\n";
                continue;
            }

            $reflection = new ReflectionClass($className);
            $namespace = $reflection->getNamespaceName();

            // 确定分类
            $category = str_replace('kuiper\\', '', $namespace);
            $category = explode('\\', $category)[0];

            if (!isset($sections[$category])) {
                $sections[$category] = ['title' => $category, 'attributes' => []];
            }

            $sections[$category]['attributes'][] = $this->generateAttributeDoc($reflection);
        }

        // 生成文档内容
        foreach ($sections as $key => $section) {
            if (empty($section['attributes'])) {
                continue;
            }

            $content .= "### [{$section['title']}](#" . strtolower(str_replace(' ', '-', $section['title'])) . ")\n\n";

            foreach ($section['attributes'] as $attrDoc) {
                $content .= $attrDoc;
            }
        }

        file_put_contents(__DIR__ . '/../docs/api/attributes.md', $content);
        echo "属性文档已生成: docs/api/attributes.md\n";
    }

    /**
     * 生成单个属性的文档
     */
    private function generateAttributeDoc(ReflectionClass $reflection): string
    {
        $doc = "### {$reflection->getShortName()}\n\n";

        // 获取 PHPDoc 注释
        $phpDoc = $reflection->getDocComment();
        if ($phpDoc) {
            $description = $this->parsePhpDocDescription($phpDoc);
            $doc .= $this->escapeText($description) . "\n\n";
        }

        // 命名空间
        $doc .= "**命名空间**: `{$reflection->getNamespaceName()}`\n\n";

        // 属性目标
        $doc .= "**用法**:\n\n";
        $doc .= "```php\nuse {$reflection->getName()};\n\n";

        // 获取构造函数参数
        $constructor = $reflection->getConstructor();
        if ($constructor) {
            $doc .= "#[{$reflection->getShortName()}(\n";

            $params = [];
            foreach ($constructor->getParameters() as $param) {
                $paramStr = '    ';
                if ($param->getType()) {
                    $paramStr .= $param->getType() . ' ';
                }
                $paramStr .= '$' . $param->getName();
                if ($param->isOptional()) {
                    $paramStr .= ' = ' . var_export($param->getDefaultValue(), true);
                }
                $params[] = $paramStr;
            }

            $doc .= implode(",\n", $params);
            $doc .= "\n)]\n```\n\n";
        } else {
            $doc .= "#[{$reflection->getShortName()}]\n```\n\n";
        }

        // 示例
        $doc .= "**示例**:\n\n";
        $doc .= $this->generateAttributeExample($reflection->getName()) . "\n\n";

        return $doc;
    }

    /**
     * 生成属性使用示例
     */
    private function generateAttributeExample(string $className): string
    {
        $shortName = (new ReflectionClass($className))->getShortName();

        return match($shortName) {
            'Component' => <<<'PHP'
```php
#[Component]
class UserService
{
    public function getUser(int $id): User
    {
        return User::find($id);
    }
}
```
PHP,
            'Configuration', 'Bean' => <<<'PHP'
```php
#[Configuration]
class AppConfiguration
{
    #[Bean]
    public function myService(): MyService
    {
        return new MyService();
    }
}
```
PHP,
            'Controller' => <<<'PHP'
```php
#[Controller]
class UserController
{
    #[GetMapping("/users")]
    public function list(): array
    {
        return ['users' => []];
    }
}
```
PHP,
            'GetMapping' => <<<'PHP'
```php
#[Controller]
class UserController
{
    #[GetMapping("/users/{id}")]
    public function get(int $id): array
    {
        return ['id' => $id];
    }
}
```
PHP,
            default => "// 请参考模块文档查看示例",
        };
    }

    /**
     * 生成接口参考文档
     */
    private function generateInterfacesDoc(): void
    {
        echo "生成接口文档...\n";

        $interfaces = [
            // DI 接口
            'kuiper\\di\\ContainerBuilderInterface',
            'kuiper\\di\\DefinitionConfiguration',

            // Web 接口
            'kuiper\\web\\controller\\ControllerInterface',

            // RPC 接口
            'kuiper\\rpc\\client\\RpcClientInterface',
            'kuiper\\rpc\\server\\ServiceInterface',
            'kuiper\\rpc\\transporter\\TransporterInterface',

            // 缓存接口
            'Psr\\Cache\\CacheItemPoolInterface',
            'Psr\\SimpleCache\\CacheInterface',

            // 日志接口
            'Psr\\Log\\LoggerInterface',
            'kuiper\\logger\\LoggerFactoryInterface',
        ];

        $content = "# 接口参考\n\n";
        $content .= "> 本文档由脚本自动生成，请勿手动编辑\n\n";
        $content .= "本文档列出了 Kuiper 框架中的公共接口。\n\n";

        foreach ($interfaces as $interfaceName) {
            if (!interface_exists($interfaceName) && !class_exists($interfaceName)) {
                echo "警告: 接口 {$interfaceName} 不存在，跳过\n";
                continue;
            }

            $reflection = new ReflectionClass($interfaceName);
            $content .= $this->generateInterfaceDoc($reflection);
        }

        file_put_contents(__DIR__ . '/../docs/api/interfaces.md', $content);
        echo "接口文档已生成: docs/api/interfaces.md\n";
    }

    /**
     * 生成单个接口的文档
     */
    private function generateInterfaceDoc(ReflectionClass $reflection): string
    {
        $doc = "## {$reflection->getShortName()}\n\n";

        // 命名空间
        $doc .= "**命名空间**: `{$reflection->getNamespaceName()}`\n\n";

        // PHPDoc 描述
        $phpDoc = $reflection->getDocComment();
        if ($phpDoc) {
            $description = $this->parsePhpDocDescription($phpDoc);
            $doc .= $description . "\n\n";
        }

        // 如果是接口
        if ($reflection->isInterface()) {
            $doc .= "**这是一个接口**\n\n";
        }

        // 方法列表
        $doc .= "### 方法\n\n";

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->isStatic()) {
                continue;
            }

            $doc .= $this->generateMethodDoc($method);
        }

        return $doc;
    }

    /**
     * 生成方法文档
     */
    private function generateMethodDoc(ReflectionMethod $method): string
    {
        $doc = "#### {$method->getName()}()\n\n";

        // 签名
        $signature = $this->generateMethodSignature($method);
        $doc .= "```php\n{$signature}\n```\n\n";

        // PHPDoc
        $phpDoc = $method->getDocComment();
        if ($phpDoc) {
            $parsed = $this->parsePhpDoc($phpDoc);

            if (!empty($parsed['description'])) {
                $doc .= $this->escapeText($parsed['description']) . "\n\n";
            }

            if (!empty($parsed['params'])) {
                $doc .= "**参数**:\n\n";
                foreach ($parsed['params'] as $param) {
                    $doc .= "- `\${$param['name']}` ({$this->escapeText($param['type'])}): {$this->escapeText($param['description'])}\n";
                }
                $doc .= "\n";
            }

            if (!empty($parsed['return'])) {
                $doc .= "**返回**: {$this->escapeText($parsed['return']['type'])} - {$this->escapeText($parsed['return']['description'])}\n\n";
            }

            if (!empty($parsed['throws'])) {
                $doc .= "**异常**:\n\n";
                foreach ($parsed['throws'] as $throw) {
                    $doc .= "- `{$throw['type']}`: {$this->escapeText($throw['description'])}\n";
                }
                $doc .= "\n";
            }
        }

        return $doc;
    }

    /**
     * 生成方法签名
     */
    private function generateMethodSignature(ReflectionMethod $method): string
    {
        $signature = '';

        // 返回类型
        if ($method->hasReturnType()) {
            $signature .= $method->getReturnType() . ' ';
        }

        // 方法名
        $signature .= $method->getName() . '(';

        // 参数
        $params = [];
        foreach ($method->getParameters() as $param) {
            $paramStr = '';

            if ($param->getType()) {
                $paramStr .= $param->getType() . ' ';
            }

            if ($param->isPassedByReference()) {
                $paramStr .= '&';
            }

            if ($param->isVariadic()) {
                $paramStr .= '...';
            }

            $paramStr .= '$' . $param->getName();

            if ($param->isOptional()) {
                $paramStr .= ' = ' . var_export($param->getDefaultValue(), true);
            }

            $params[] = $paramStr;
        }

        $signature .= implode(', ', $params);
        $signature .= ')';

        return $signature;
    }

    /**
     * 解析 PHPDoc 注释
     */
    private function parsePhpDoc(string $phpDoc): array
    {
        $phpDoc = preg_replace('/^\s*\/\*\*|\s*\*\/|\s*\*\s?@mixin.*$/m', '', $phpDoc);
        $phpDoc = trim($phpDoc);

        // 如果没有有效的 PHPDoc，返回空结果
        if (empty($phpDoc)) {
            return [
                'description' => '',
                'params' => [],
                'return' => null,
                'throws' => [],
            ];
        }

        try {
            $tokens = new TokenIterator($this->lexer->tokenize($phpDoc));
            $node = $this->phpDocParser->parse($tokens);
        } catch (\Throwable $e) {
            // 如果解析失败，返回空结果
            return [
                'description' => $this->cleanDescription($phpDoc),
                'params' => [],
                'return' => null,
                'throws' => [],
            ];
        }

        $result = [
            'description' => '',
            'params' => [],
            'return' => null,
            'throws' => [],
        ];

        // 描述
        $result['description'] = $this->cleanDescription($node->getAttribute('description') ?? '');

        // 参数
        foreach ($node->getParamTagValues() as $param) {
            $result['params'][] = [
                'name' => $param->parameterName,
                'type' => (string) $param->type,
                'description' => $this->cleanDescription($param->description),
            ];
        }

        // 返回值
        foreach ($node->getReturnTagValues() as $return) {
            $result['return'] = [
                'type' => (string) $return->type,
                'description' => $this->cleanDescription($return->description),
            ];
            break;
        }

        // 异常
        foreach ($node->getThrowsTagValues() as $throws) {
            $result['throws'][] = [
                'type' => (string) $throws->type,
                'description' => $this->cleanDescription($throws->description),
            ];
        }

        return $result;
    }

    /**
     * 解析 PHPDoc 描述部分
     */
    /**
     * 转义 Markdown 正文中的尖括号与 & 符号.
     *
     * PHPDoc 里的泛型（如 iterable<string, mixed>）在 VitePress 中会被
     * Vue 编译器当成 HTML 标签开始，必须转义后文档才能构建。
     */
    private function escapeText(string $text): string
    {
        return str_replace(['&', '<', '>'], ['&amp;', '&lt;', '&gt;'], $text);
    }

    private function parsePhpDocDescription(string $phpDoc): string
    {
        $phpDoc = preg_replace('/^\s*\/\*\*|\s*\*\/|\s*\*\s?/m', '', $phpDoc);
        return trim($this->cleanDescription($phpDoc));
    }

    /**
     * 清理描述文本
     */
    private function cleanDescription(string $description): string
    {
        return trim(preg_replace('/\s+/', ' ', $description));
    }
}

// 执行生成
if (php_sapi_name() === 'cli') {
    $generator = new ApiDocGenerator();
    $generator->generate();
}
