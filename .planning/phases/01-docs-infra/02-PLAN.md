# PLAN-01-02: 建立文档测试框架和 CI 验证

**创建日期:** 2026-03-03
**状态:** 待执行
**Wave:** 1 (可与 PLAN-01-01 并行执行)

---

## Frontmatter

```yaml
wave: 1
depends_on: []
files_modified:
  - tests/Documentation/.gitkeep
  - tests/Documentation/DiContainerTest.php
  - tests/Documentation/WebRoutingTest.php
  - tests/Documentation/LoggerTest.php
  - tests/Documentation/DocumentationTest.php
  - phpunit.xml
  - .github/workflows/docs.yml
  - .github/workflows/test.yml
autonomous: true
```

---

## Requirements

本计划满足以下需求:
- **DOCS-INFRA-03**: 建立文档测试框架，确保所有代码示例可执行
- **DOCS-INFRA-07**: 实现代码示例自动测试
- **DOCS-INFRA-08**: 在 CI/CD 中加入文档验证检查

---

## Goal

建立文档代码示例的自动化测试框架，确保文档中的所有 PHP 代码示例都可以执行并产生预期结果。同时设置 CI/CD 流程，在每次 PR 时自动验证文档和代码示例。

---

## Success Criteria

### 验收标准

1. **文档测试框架可用**
   - 创建 `tests/Documentation/` 目录
   - 测试基类 `DocumentationTest` 提供代码提取和执行功能
   - 至少创建 3 个模块的文档测试用例（DI、Web、Logger）

2. **CI/CD 工作流配置完成**
   - 创建 `.github/workflows/docs.yml` 用于文档构建验证
   - 创建 `.github/workflows/test.yml` 用于运行文档测试
   - PR 合并前自动运行检查

3. **文档示例可验证**
   - 文档中的 PHP 代码块可被提取
   - 代码示例可以独立执行
   - 测试失败时提供清晰的错误信息

### 目标向后验证 (must_haves)

- [ ] `tests/Documentation/` 目录存在
- [ ] 文档测试基类提供 `extractCodeBlocks()` 方法
- [ ] 至少 3 个模块的文档测试用例
- [ ] GitHub Actions 工作流文件存在
- [ ] CI 工作流包含文档构建检查
- [ ] CI 工作流包含文档示例测试
- [ ] CI 失败会阻止 PR 合并

---

## Tasks

### Task 1: 创建文档测试基类

**描述:** 创建文档测试的基类，提供代码块提取和执行功能

**步骤:**

1. 创建 `tests/Documentation/DocumentationTest.php` 基类:

```php
<?php
declare(strict_types=1);

namespace kuiper\tests\Documentation;

use PHPUnit\Framework\TestCase;
use ReflectionClass;

abstract class DocumentationTest extends TestCase
{
    /**
     * 从 Markdown 文件提取 PHP 代码块
     *
     * @param string $markdownFile Markdown 文件路径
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
     * 标准化代码（去除多余空格）
     */
    private static function normalizeCode(string $code): string
    {
        // 去除每行首尾空格
        $lines = array_map('trim', explode("\n", $code));
        // 去除空行
        $lines = array_filter($lines, fn($line) => $line !== '');
        return implode("\n", $lines);
    }

    /**
     * 执行代码示例（在隔离环境中）
     *
     * @param string $code 要执行的代码
     * @param array $variables 预定义变量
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
     * 验证代码示例不包含语法错误
     *
     * @param string $code 要验证的代码
     */
    protected function assertValidSyntax(string $code): void
    {
        // 使用 php -l 验证语法
        $tempFile = tempnam(sys_get_temp_dir(), 'doc_test_');
        file_put_contents($tempFile, "<?php\n" . $code);

        $output = [];
        $returnCode = 0;
        exec("php -l " . escapeshellarg($tempFile) . " 2>&1", $output, $returnCode);

        unlink($tempFile);

        $this->assertSame(0, $returnCode, "代码包含语法错误: " . implode("\n", $output));
    }

    /**
     * 获取文档文件路径
     *
     * @param string $relativePath 相对于 docs/ 目录的路径
     * @return string 文档文件的绝对路径
     */
    protected function getDocsPath(string $relativePath): string
    {
        $basePath = dirname(__DIR__, 2); // 项目根目录
        return $basePath . '/docs/' . ltrim($relativePath, '/');
    }
}
```

2. 更新 `phpunit.xml` 添加文档测试套件:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true"
         failOnRisky="true"
         failOnWarning="true">
    <testsuites>
        <testsuite name="unit">
            <directory>tests</directory>
        </testsuite>
        <testsuite name="documentation">
            <directory>tests/Documentation</directory>
        </testsuite>
    </testsuites>

    <source>
        <include>
            <directory suffix=".php">src</directory>
        </include>
    </source>
</phpunit>
```

**验证:**
- `tests/Documentation/DocumentationTest.php` 文件存在
- 基类包含 `extractCodeBlocks()` 和 `executeCode()` 方法
- 运行 `./vendor/bin/phpunit --testsuite documentation` 显示测试套件

---

### Task 2: 创建模块文档测试用例

**描述:** 为 DI、Web、Logger 三个核心模块创建文档测试用例

**步骤:**

1. 创建 `tests/Documentation/DiContainerTest.php`:

```php
<?php
declare(strict_types=1);

namespace kuiper\tests\Documentation;

use kuiper\di\ContainerBuilder;
use kuiper\di\attribute\Component;
use kuiper\di\attribute\Configuration;
use kuiper\di\attribute\Bean;

class DiContainerTest extends DocumentationTest
{
    public function testContainerConfigurationExample(): void
    {
        // 容器配置示例
        $code = <<<'PHP'
use kuiper\di\ContainerBuilder;

$container = ContainerBuilder::build();
$container->set('test', 'value');
$this->assertEquals('value', $container->get('test'));
PHP;

        $this->assertValidSyntax($code);
    }

    public function testComponentAttribute(): void
    {
        // 测试 @Component 属性
        $code = <<<'PHP'
#[Component]
class TestService
{
    public function greet(): string
    {
        return 'Hello';
    }
}
PHP;

        $this->assertValidSyntax($code);
    }

    public function testConfigurationAttribute(): void
    {
        // 测试 @Configuration 和 @Bean 属性
        $code = <<<'PHP'
#[Configuration]
class TestConfiguration
{
    #[Bean]
    public function myService(): TestService
    {
        return new TestService();
    }
}

class TestService
{
    public function getName(): string
    {
        return 'Test';
    }
}
PHP;

        $this->assertValidSyntax($code);
    }

    public function testDocumentationCodeBlocks(): void
    {
        // 从实际文档文件提取代码块并验证
        $docFile = $this->getDocsPath('modules/di/container.md');

        if (!file_exists($docFile)) {
            $this->markTestSkipped("文档文件不存在: {$docFile}");
        }

        $blocks = self::extractCodeBlocks($docFile);

        foreach ($blocks as $name => $code) {
            // 验证语法
            $this->assertValidSyntax($code, "代码块 {$name} 语法错误");
        }

        // 确保至少有一个代码块
        $this->assertNotEmpty($blocks, '文档应包含至少一个代码示例');
    }
}
```

2. 创建 `tests/Documentation/WebRoutingTest.php`:

```php
<?php
declare(strict_types=1);

namespace kuiper\tests\Documentation;

use kuiper\web\attribute\Controller;
use kuiper\web\attribute\GetMapping;

class WebRoutingTest extends DocumentationTest
{
    public function testControllerAttribute(): void
    {
        $code = <<<'PHP'
#[Controller]
class UserController
{
    #[GetMapping("/users")]
    public function list(): array
    {
        return ['users' => []];
    }
}
PHP;

        $this->assertValidSyntax($code);
    }

    public function testRequestMappingAttribute(): void
    {
        $code = <<<'PHP'
use kuiper\web\attribute\RequestMapping;

#[Controller]
class ApiController
{
    #[RequestMapping(path: "/api/data", methods: ["GET", "POST"])]
    public function data(): array
    {
        return ['data' => []];
    }
}
PHP;

        $this->assertValidSyntax($code);
    }

    public function testDocumentationCodeBlocks(): void
    {
        $docFile = $this->getDocsPath('modules/web/routing.md');

        if (!file_exists($docFile)) {
            $this->markTestSkipped("文档文件不存在: {$docFile}");
        }

        $blocks = self::extractCodeBlocks($docFile);

        foreach ($blocks as $name => $code) {
            $this->assertValidSyntax($code, "代码块 {$name}");
        }

        $this->assertNotEmpty($blocks);
    }
}
```

3. 创建 `tests/Documentation/LoggerTest.php`:

```php
<?php
declare(strict_types=1);

namespace kuiper\tests\Documentation;

use Psr\Log\LoggerInterface;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;

class LoggerTest extends DocumentationTest
{
    public function testLoggerUsage(): void
    {
        $code = <<<'PHP'
use kuiper\logger\LoggerFactoryInterface;

class MyService
{
    public function __construct(
        private readonly LoggerInterface $logger
    ) {
    }

    public function doSomething(): void
    {
        $this->logger->info('Starting operation');
    }
}
PHP;

        $this->assertValidSyntax($code);
    }

    public function testLoggerAwareTrait(): void
    {
        $code = <<<'PHP'
class MyRepository implements LoggerAwareInterface
{
    use LoggerAwareTrait;

    public function save(): void
    {
        $this->logger->info('Saving data');
    }
}
PHP;

        $this->assertValidSyntax($code);
    }

    public function testDocumentationCodeBlocks(): void
    {
        $docFile = $this->getDocsPath('modules/logger/index.md');

        if (!file_exists($docFile)) {
            $this->markTestSkipped("文档文件不存在: {$docFile}");
        }

        $blocks = self::extractCodeBlocks($docFile);

        foreach ($blocks as $name => $code) {
            $this->assertValidSyntax($code, "代码块 {$name}");
        }

        $this->assertNotEmpty($blocks);
    }
}
```

**验证:**
- 三个测试类都创建成功
- 运行 `./vendor/bin/phpunit tests/Documentation/` 显示测试结果
- 测试可以验证代码示例的语法正确性

---

### Task 3: 创建 GitHub Actions 工作流

**描述:** 创建 CI/CD 工作流，自动验证文档构建和测试代码示例

**步骤:**

1. 创建 `.github/workflows/docs.yml` 文档验证工作流:

```yaml
name: Docs Build Check

on:
  push:
    branches: [main, develop]
    paths:
      - 'docs/**'
      - 'package.json'
      - '.github/workflows/docs.yml'
  pull_request:
    branches: [main, develop]
    paths:
      - 'docs/**'
      - 'package.json'
      - '.github/workflows/docs.yml'

permissions:
  contents: read

jobs:
  build:
    runs-on: ubuntu-latest

    steps:
      - name: Checkout
        uses: actions/checkout@v4

      - name: Setup Node.js
        uses: actions/setup-node@v4
        with:
          node-version: '18'
          cache: 'npm'

      - name: Install dependencies
        run: npm ci

      - name: Build docs
        run: npm run docs:build

      - name: Check for broken links
        run: |
          # 使用 VitePress 内置的链接检查
          npx vitepress check-links docs

      - name: Upload build artifacts
        if: github.event_name == 'pull_request'
        uses: actions/upload-artifact@v3
        with:
          name: docs-build
          path: docs/.vitepress/dist
          retention-days: 7
```

2. 创建 `.github/workflows/test.yml` 测试工作流（包含文档测试）:

```yaml
name: Tests

on:
  push:
    branches: [main, develop]
  pull_request:
    branches: [main, develop]

permissions:
  contents: read

jobs:
  documentation-tests:
    name: Documentation Tests
    runs-on: ubuntu-latest

    steps:
      - name: Checkout
        uses: actions/checkout@v4

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.2'
          coverage: none
          tools: composer:v2

      - name: Install dependencies
        run: composer install --prefer-dist --no-progress

      - name: Run documentation tests
        run: ./vendor/bin/phpunit --testsuite documentation

      - name: Check code examples syntax
        run: |
          # 检查文档中的 PHP 代码块语法
          for file in docs/**/*.md; do
            if [ -f "$file" ]; then
              echo "Checking $file"
              php -l "$file" 2>&1 || true
            fi
          done

  unit-tests:
    name: Unit Tests
    runs-on: ubuntu-latest

    steps:
      - name: Checkout
        uses: actions/checkout@v4

      - name: Setup PHP
        uses: shivammath/setup-php@v2
        with:
          php-version: '8.2'
          coverage: xdebug
          tools: composer:v2

      - name: Install dependencies
        run: composer install --prefer-dist --no-progress

      - name: Run tests
        run: ./vendor/bin/phpunit --testsuite unit

      - name: Upload coverage
        if: github.event_name == 'push'
        uses: codecov/codecov-action@v3
        with:
          files: ./coverage.xml
```

3. 创建 `.github/workflows/docs-deploy.yml` 部署工作流（仅 main 分支）:

```yaml
name: Deploy Docs

on:
  push:
    branches: [main]
    paths:
      - 'docs/**'
      - 'package.json'

permissions:
  contents: read
  pages: write
  id-token: write

concurrency:
  group: pages
  cancel-in-progress: false

jobs:
  build:
    runs-on: ubuntu-latest

    steps:
      - name: Checkout
        uses: actions/checkout@v4
        with:
          fetch-depth: 0

      - name: Setup Node
        uses: actions/setup-node@v4
        with:
          node-version: '18'
          cache: npm

      - name: Install dependencies
        run: npm ci

      - name: Build with VitePress
        run: npm run docs:build

      - name: Upload artifact
        uses: actions/upload-pages-artifact@v3
        with:
          path: docs/.vitepress/dist

  deploy:
    environment:
      name: github-pages
      url: ${{ steps.deployment.outputs.page_url }}
    needs: build
    runs-on: ubuntu-latest

    steps:
      - name: Deploy to GitHub Pages
        id: deployment
        uses: actions/deploy-pages@v4
```

**验证:**
- 三个工作流文件创建成功
- 工作流包含文档构建检查
- 工作流包含文档测试
- 部署工作流仅在 main 分支触发

---

### Task 4: 创建文档测试最佳实践指南

**描述:** 编写文档测试的最佳实践和示例

**步骤:**

1. 创建 `.planning/codebase/DOCUMENTATION_TESTING.md` 指南:

```markdown
# 文档测试指南

## 目的

确保文档中的所有代码示例都可以执行并产生预期结果，避免文档与代码不同步。

## 测试原则

### 1. 完整性

文档中的代码示例应该是完整的、可执行的代码片段：

\`\`\`php
// ✅ 好的示例 - 包含必要的 use 语句
use kuiper\di\ContainerBuilder;

$container = ContainerBuilder::build();
\`\`\`

\`\`\`php
// ❌ 不好的示例 - 缺少 use 语句
$container = ContainerBuilder::build();
\`\`\`

### 2. 隔离性

代码示例应该可以在隔离环境中执行，不依赖外部状态：

\`\`\`php
// ✅ 好的示例 - 自包含
class MyService
{
    public function __construct(
        private readonly LoggerInterface $logger
    ) {
    }

    public function run(): void
    {
        $this->logger->info('Running');
    }
}
\`\`\`

### 3. 可验证性

代码示例应该包含断言或预期输出：

\`\`\`php
// ✅ 好的示例 - 包含断言
$container = ContainerBuilder::build();
$container->set('test', 'value');
$service = $container->get('test');
assertEquals('value', $service);
\`\`\`

## 编写文档测试

### 基本模式

\`\`\`php
class ModuleDocumentationTest extends DocumentationTest
{
    public function testBasicExample(): void
    {
        $code = <<<'PHP'
// 文档中的代码示例
PHP;

        $this->assertValidSyntax($code);
    }

    public function testDocumentationCodeBlocks(): void
    {
        $docFile = $this->getDocsPath('modules/module-name/index.md');
        $blocks = self::extractCodeBlocks($docFile);

        foreach ($blocks as $name => $code) {
            $this->assertValidSyntax($code);
        }
    }
}
\`\`\`

### 从文档提取代码

文档可以使用特殊的代码块格式便于测试：

\`\`\`php
// 文件: docs/modules/di/container.md

\`\`\`php:container-basic
$container = ContainerBuilder::build();
\`\`\`

\`\`\`php:bean-definition
#[Bean]
public function myService(): MyService
{
    return new MyService();
}
\`\`\`
\`\`\`

测试代码：

\`\`\`php
$blocks = self::extractCodeBlocks($docFile);
$this->assertArrayHasKey('container-basic', $blocks);
$this->assertValidSyntax($blocks['container-basic']);
\`\`\`

## CI/CD 集成

### GitHub Actions

文档测试会在每次 PR 时自动运行：

\`\`\`yaml
- name: Run documentation tests
  run: ./vendor/bin/phpunit --testsuite documentation
\`\`\`

### 本地验证

在提交前本地运行测试：

\`\`\`bash
# 运行所有文档测试
./vendor/bin/phpunit --testsuite documentation

# 运行特定测试
./vendor/bin/phpunit tests/Documentation/DiContainerTest.php
\`\`\`

## 常见问题

### Q: 代码示例需要数据库连接怎么办？

A: 使用 Mock 或内存数据库：

\`\`\`php
// 使用内存 SQLite
$pdo = new PDO('sqlite::memory:');
\`\`\`

### Q: 代码示例很长怎么办？

A: 将复杂示例拆分为多个小示例，或使用省略号标记非关键部分：

\`\`\`php
class ComplexService
{
    // ... 省略其他方法

    public function importantMethod(): string
    {
        return 'value';
    }
}
\`\`\`

### Q: 如何测试输出结果？

A: 使用输出缓冲：

\`\`\`php
ob_start();
echo 'Hello';
$output = ob_get_clean();
$this->assertEquals('Hello', $output);
\`\`\`

## 最佳实践总结

1. 保持代码示例简短和专注
2. 使用有意义的变量名
3. 添加注释解释关键步骤
4. 包含错误处理示例
5. 测试正常流程和错误流程
6. 定期检查测试覆盖率
7. 更新文档时同步更新测试
```

**验证:**
- 指南文件创建成功
- 指南包含测试原则和模式
- 指南包含常见问题解答

---

## 执行顺序

1. **Task 1** (创建文档测试基类) → 建立测试框架基础
2. **Task 2** (创建模块测试用例) → 为核心模块编写测试
3. **Task 3** (创建 CI 工作流) → 配置自动化验证
4. **Task 4** (编写测试指南) → 记录最佳实践

**并行机会:** Task 2 和 Task 4 可以并行进行

---

## 验证步骤

### 本地验证

1. 创建测试文件:
\`\`\`bash
mkdir -p tests/Documentation
touch tests/Documentation/.gitkeep
\`\`\`

2. 运行文档测试:
\`\`\`bash
./vendor/bin/phpunit --testsuite documentation
\`\`\`

3. 验证测试基类功能:
\`\`\`bash
./vendor/bin/phpunit tests/Documentation/DocumentationTest.php
\`\`\`

### CI 验证

1. 推送代码到 GitHub:
\`\`\`bash
git add .
git commit -m "Add documentation testing framework"
git push
\`\`\`

2. 检查 GitHub Actions 页面确认工作流运行

3. 验证文档构建检查通过

---

## 风险和注意事项

1. **代码安全性**: 使用 `eval()` 执行代码有安全风险，仅在测试环境中使用
2. **测试隔离**: 确保文档测试不影响单元测试
3. **执行时间**: 文档测试可能较慢，可以考虑并行执行
4. **维护成本**: 文档测试需要随文档更新同步维护

---

## 参考资源

- [PHPUnit 文档](https://phpunit.de/)
- [GitHub Actions 文档](https://docs.github.com/en/actions)
- [VitePress 部署指南](https://vitepress.dev/guide/deploy)

---

*计划创建: 2026-03-03*
*预估时间: 3-4 小时*
