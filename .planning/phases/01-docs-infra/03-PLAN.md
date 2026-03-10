# PLAN-01-03: 实现 API 文档自动生成

**创建日期:** 2026-03-03
**状态:** 待执行
**Wave:** 2 (依赖 PLAN-01-01 完成)

---

## Frontmatter

```yaml
wave: 2
depends_on:
  - PLAN-01-01
files_modified:
  - docs/api/index.md
  - docs/api/attributes.md
  - docs/api/interfaces.md
  - scripts/generate-api-docs.php
  - .github/workflows/api-docs.yml
  - src/di/attribute/*.php
  - src/web/attribute/*.php
  - composer.json
autonomous: true
```

---

## Requirements

本计划满足以下需求:
- **DOCS-INFRA-06**: 集成交互式 API 文档（Scalar/OpenAPI）
- **DOCS-INFRA-01**: 建立模块化 Markdown 文档结构（API 参考）

---

## Goal

实现 API 文档自动生成系统，从 PHP 源码和 PHPDoc 注释提取 API 信息，生成交互式的 API 参考文档，确保文档与代码保持同步。

---

## Success Criteria

### 验收标准

1. **API 文档生成脚本可用**
   - `scripts/generate-api-docs.php` 脚本可以执行
   - 从源码提取 PHPDoc 注释
   - 生成 Markdown 格式的 API 文档

2. **API 文档内容完整**
   - 属性参考文档包含所有 `#[Attribute]` 定义
   - 接口参考文档包含公共接口和类
   - 文档包含参数、返回值、异常信息

3. **文档与代码同步**
   - CI 工作流自动检查 API 文档是否需要更新
   - 代码变更时提示重新生成文档

4. **交互式 API 文档**
   - Web 模块的 API 可以生成 OpenAPI 规范
   - Scalar 组件展示交互式 API 文档

### 目标向后验证 (must_haves)

- [ ] API 文档生成脚本存在
- [ ] `docs/api/attributes.md` 文件包含所有属性定义
- [ ] `docs/api/interfaces.md` 文件包含公共接口
- [ ] 脚本可以从源码提取 PHPDoc 注释
- [ ] CI 工作流包含 API 文档检查
- [ ] Web 模块可以生成 OpenAPI 规范

---

## Tasks

### Task 1: 创建 API 文档生成脚本

**描述:** 使用 PHPStan/phpdoc-parser 从源码提取 API 信息

**步骤:**

1. 检查项目中是否已有 phpstan/phpdoc-parser:

```bash
composer show | grep phpdoc-parser
```

2. 如果没有，添加到 composer.json:

```json
{
  "require-dev": {
    "phpstan/phpdoc-parser": "^2.3"
  }
}
```

3. 创建 `scripts/generate-api-docs.php` 脚本:

```php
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
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;
use ReflectionParameter;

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
            'kuiper\\di\\attribute\\Component',
            'kuiper\\di\\attribute\\Configuration',
            'kuiper\\di\\attribute\\Bean',
            'kuiper\\di\\attribute\\Autowired',
            'kuiper\\di\\attribute\\Primary',
            'kuiper\\di\\attribute\\Scope',

            // Web 属性
            'kuiper\\web\\attribute\\Controller',
            'kuiper\\web\\attribute\\GetMapping',
            'kuiper\\web\\attribute\\PostMapping',
            'kuiper\\web\\attribute\\PutMapping',
            'kuiper\\web\\attribute\\DeleteMapping',
            'kuiper\\web\\attribute\\PatchMapping',
            'kuiper\\web\\attribute\\RequestMapping',
            'kuiper\\web\\attribute\\RequestBody',
            'kuiper\\web\\attribute\\RequestParam',
            'kuiper\\web\\attribute\\PathVariable',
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
            $doc .= $description . "\n\n";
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
                $doc .= $parsed['description'] . "\n\n";
            }

            if (!empty($parsed['params'])) {
                $doc .= "**参数**:\n\n";
                foreach ($parsed['params'] as $param) {
                    $doc .= "- `\${$param['name']}` ({$param['type']}): {$param['description']}\n";
                }
                $doc .= "\n";
            }

            if (!empty($parsed['return'])) {
                $doc .= "**返回**: {$parsed['return']['type']} - {$parsed['return']['description']}\n\n";
            }

            if (!empty($parsed['throws'])) {
                $doc .= "**异常**:\n\n";
                foreach ($parsed['throws'] as $throw) {
                    $doc .= "- `{$throw['type']}`: {$throw['description']}\n";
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

        $tokens = new TokenIterator($this->lexer->tokenize($phpDoc));
        $node = $this->phpDocParser->parse($tokens);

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
```

4. 添加执行权限:

```bash
chmod +x scripts/generate-api-docs.php
```

**验证:**
- 脚本文件存在且有执行权限
- 运行 `php scripts/generate-api-docs.php` 生成文档
- 生成的文档文件存在于 `docs/api/` 目录

---

### Task 2: 生成初始 API 文档

**描述:** 运行脚本生成初始 API 参考文档

**步骤:**

1. 创建 API 文档目录:

```bash
mkdir -p docs/api
```

2. 创建 `docs/api/index.md` 索引页:

```markdown
# API 参考

Kuiper 框架的完整 API 参考。

## 内容

- [属性参考](/api/attributes) - 所有可用属性的详细说明
- [接口参考](/api/interfaces) - 公共接口和类的文档
- [OpenAPI 规范](/api/openapi.json) - Web 模块的 OpenAPI 规范（即将推出）

## 快速查找

### 按模块

| 模块 | 属性 | 接口 |
|------|------|------|
| 依赖注入 | @Component, @Configuration, @Bean | ContainerBuilderInterface |
| Web 框架 | @Controller, @GetMapping, @PostMapping | ControllerInterface |
| RPC | - | RpcClientInterface, TransporterInterface |
| 缓存 | - | CacheItemPoolInterface, CacheInterface |
| 日志 | - | LoggerInterface, LoggerFactoryInterface |

### 按用途

| 用途 | 相关属性 |
|------|----------|
| 定义组件 | @Component, @Configuration, @Bean |
| 路由定义 | @GetMapping, @PostMapping, @RequestMapping |
| 依赖注入 | @Autowired, @Primary |
| 请求处理 | @RequestBody, @RequestParam, @PathVariable |

## 文档说明

本文档由脚本自动生成，与代码保持同步。如需重新生成，请运行：

```bash
php scripts/generate-api-docs.php
```
```

3. 运行文档生成脚本:

```bash
php scripts/generate-api-docs.php
```

4. 检查生成的文档:

```bash
cat docs/api/attributes.md
cat docs/api/interfaces.md
```

**验证:**
- `docs/api/attributes.md` 文件包含属性列表
- `docs/api/interfaces.md` 文件包含接口列表
- 文档格式正确，可在 VitePress 中正常显示

---

### Task 3: 配置 Web 模块的 OpenAPI 生成

**描述:** 为 Web 模块创建 OpenAPI 规范生成器

**步骤:**

1. 创建 `scripts/generate-openapi.php` 脚本:

```php
#!/usr/bin/env php
<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use kuiper\web\attribute\Controller;
use kuiper\web\attribute\GetMapping;
use kuiper\web\attribute\PostMapping;
use kuiper\web\attribute\PutMapping;
use kuiper\web\attribute\DeleteMapping;
use kuiper\web\attribute\RequestMapping;
use ReflectionClass;
use ReflectionMethod;

/**
 * OpenAPI 规范生成器
 */
class OpenApiGenerator
{
    private array $paths = [];

    public function generate(): void
    {
        echo "生成 OpenAPI 规范...\n";

        // 扫描控制器
        $this->scanControllers('src/controller');

        // 生成 OpenAPI 文档
        $openapi = [
            'openapi' => '3.0.0',
            'info' => [
                'title' => 'Kuiper Framework API',
                'version' => '1.0.0',
                'description' => 'Kuiper 框架 Web 模块的 OpenAPI 规范',
            ],
            'paths' => $this->paths,
        ];

        file_put_contents(
            __DIR__ . '/../docs/api/openapi.json',
            json_encode($openapi, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        echo "OpenAPI 规范已生成: docs/api/openapi.json\n";
    }

    private function scanControllers(string $directory): void
    {
        if (!is_dir($directory)) {
            echo "控制器目录不存在: {$directory}\n";
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->getExtension() === 'php') {
                $this->processControllerFile($file->getPathname());
            }
        }
    }

    private function processControllerFile(string $file): void
    {
        require_once $file;

        $className = $this->getClassNameFromFile($file);
        if (!$className || !class_exists($className)) {
            return;
        }

        $reflection = new ReflectionClass($className);

        // 检查是否是控制器
        if (!$reflection->getAttributes(Controller::class)) {
            return;
        }

        $this->processController($reflection);
    }

    private function processController(ReflectionClass $reflection): void
    {
        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $this->processControllerMethod($method);
        }
    }

    private function processControllerMethod(ReflectionMethod $method): void
    {
        // 检查路由属性
        $attributes = $method->getAttributes();

        foreach ($attributes as $attribute) {
            $httpMethod = $this->getHttpMethod($attribute->getName());
            if (!$httpMethod) {
                continue;
            }

            $instance = $attribute->newInstance();
            $path = $this->getRoutePath($instance);

            if ($path) {
                $this->addPath($httpMethod, $path, $method);
            }
        }
    }

    private function getHttpMethod(string $attributeName): ?string
    {
        return match($attributeName) {
            GetMapping::class => 'get',
            PostMapping::class => 'post',
            PutMapping::class => 'put',
            DeleteMapping::class => 'delete',
            PatchMapping::class => 'patch',
            RequestMapping::class => null, // 需要特殊处理
            default => null,
        };
    }

    private function getRoutePath(object $attribute): string
    {
        return match($attribute::class) {
            GetMapping::class, PostMapping::class, PutMapping::class,
            DeleteMapping::class, PatchMapping::class => $attribute->path ?? $attribute->value ?? '/',
            RequestMapping::class => $attribute->path ?? $attribute->value ?? '/',
            default => '/',
        };
    }

    private function addPath(string $method, string $path, ReflectionMethod $controllerMethod): void
    {
        $operationId = $controllerMethod->getDeclaringClass()->getShortName() . '_' . $controllerMethod->getName();

        $this->paths[$path][strtolower($method)] = [
            'operationId' => $operationId,
            'summary' => $this->getMethodSummary($controllerMethod),
            'description' => $this->getMethodDescription($controllerMethod),
            'responses' => [
                '200' => [
                    'description' => '成功响应',
                    'content' => [
                        'application/json' => [
                            'schema' => [
                                'type' => 'object',
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    private function getMethodSummary(ReflectionMethod $method): string
    {
        $phpDoc = $method->getDocComment();
        if ($phpDoc && preg_match('/@summary\s+(.*)/', $phpDoc, $matches)) {
            return trim($matches[1]);
        }
        return $method->getName();
    }

    private function getMethodDescription(ReflectionMethod $method): string
    {
        $phpDoc = $method->getDocComment();
        if ($phpDoc) {
            $phpDoc = preg_replace('/^\s*\/\*\*|\s*\*\/|\s*\*\s?/m', '', $phpDoc);
            return trim($phpDoc);
        }
        return '';
    }

    private function getClassNameFromFile(string $file): ?string
    {
        $content = file_get_contents($file);

        if (preg_match('/namespace\s+([\w\\\\]+);/', $content, $namespaceMatch)) {
            $namespace = $namespaceMatch[1];

            if (preg_match('/class\s+(\w+)/', $content, $classMatch)) {
                return $namespace . '\\' . $classMatch[1];
            }
        }

        return null;
    }
}

// 执行生成
if (php_sapi_name() === 'cli') {
    $generator = new OpenApiGenerator();
    $generator->generate();
}
```

2. 添加到 composer.json 脚本:

```json
{
  "scripts": {
    "docs:api": "php scripts/generate-api-docs.php",
    "docs:openapi": "php scripts/generate-openapi.php"
  }
}
```

**验证:**
- OpenAPI 生成脚本存在
- 运行 `php scripts/generate-openapi.php` 生成规范文件
- 生成的 `openapi.json` 符合 OpenAPI 3.0 规范

---

### Task 4: 创建 API 文档 CI 检查

**描述:** 创建 CI 工作流检查 API 文档是否需要更新

**步骤:**

1. 创建 `.github/workflows/api-docs.yml` 工作流:

```yaml
name: API Documentation Check

on:
  push:
    branches: [main, develop]
    paths:
      - 'src/**'
      - 'scripts/generate-api-docs.php'
  pull_request:
    branches: [main, develop]
    paths:
      - 'src/**'
      - 'scripts/generate-api-docs.php'

permissions:
  contents: read

jobs:
  check-api-docs:
    runs-on: ubuntu-latest

    steps:
      - name: Checkout
        uses: actions/checkout@v4

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.2'
          tools: composer:v2

      - name: Install dependencies
        run: composer install --prefer-dist --no-progress

      - name: Generate API docs
        run: php scripts/generate-api-docs.php

      - name: Check for changes
        run: |
          if ! git diff --quiet docs/api/; then
            echo "检测到 API 文档需要更新！"
            echo "请运行: php scripts/generate-api-docs.php"
            git diff docs/api/
            exit 1
          fi
          echo "API 文档与代码同步"

      - name: Generate OpenAPI spec
        run: php scripts/generate-openapi.php

      - name: Check OpenAPI changes
        run: |
          if ! git diff --quiet docs/api/openapi.json; then
            echo "检测到 OpenAPI 规范需要更新！"
            echo "请运行: php scripts/generate-openapi.php"
            git diff docs/api/openapi.json
            exit 1
          fi
          echo "OpenAPI 规范与代码同步"

  validate-openapi:
    runs-on: ubuntu-latest

    steps:
      - name: Checkout
        uses: actions/checkout@v4

      - name: Validate OpenAPI
        run: |
          if [ -f docs/api/openapi.json ]; then
            # 使用 ajv-cli 验证
            npm install -g ajv-cli
            ajv validate -s node_modules/@apidevtools/openapi-schema/dist/schema.json -d docs/api/openapi.json
          fi
```

2. 添加到 package.json 脚本:

```json
{
  "scripts": {
    "docs:check": "npm run docs:build && php scripts/generate-api-docs.php"
  }
}
```

**验证:**
- CI 工作流文件存在
- 工作流包含 API 文档检查步骤
- 修改源代码后 CI 会检测文档是否需要更新

---

## 执行顺序

1. **Task 1** (创建生成脚本) → 开发文档生成工具
2. **Task 2** (生成初始文档) → 运行脚本生成文档
3. **Task 3** (OpenAPI 生成) → 创建 OpenAPI 规范生成器
4. **Task 4** (CI 检查) → 配置自动化验证

**并行机会:** Task 3 和 Task 2 可以并行

---

## 验证步骤

### 本地验证

1. 生成 API 文档:
\`\`\`bash
php scripts/generate-api-docs.php
\`\`\`

2. 检查生成的文件:
\`\`\`bash
ls -la docs/api/
cat docs/api/attributes.md | head -50
\`\`\`

3. 生成 OpenAPI 规范:
\`\`\`bash
php scripts/generate-openapi.php
cat docs/api/openapi.json | jq .
\`\`\`

4. 验证文档在 VitePress 中显示:
\`\`\`bash
npm run docs:dev
\`\`\`

访问 http://localhost:5173/api/

### CI 验证

1. 修改源代码中的 PHPDoc 注释
2. 运行生成脚本
3. 检查 git diff 确认文档更新
4. 推送到 GitHub 检查 CI 工作流

---

## 风险和注意事项

1. **PHPDoc 格式**: 确保源代码中的 PHPDoc 注释格式正确
2. **性能**: 大型项目的 API 文档生成可能需要较长时间
3. **维护成本**: 添加新的属性或接口时需要更新脚本
4. **OpenAPI 覆盖**: OpenAPI 生成器可能无法捕获所有路由定义

---

## 参考资源

- [OpenAPI 规范](https://swagger.io/specification/)
- [PHPStan PHPDoc Parser](https://github.com/phpstan/phpdoc-parser)
- [Scalar](https://scalar.com/) - 交互式 API 文档工具

---

*计划创建: 2026-03-03*
*预估时间: 4-5 小时*
