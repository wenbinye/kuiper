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
  run: ./vendor/bin/phpunit tests/Documentation/
\`\`\`

### 本地验证

在提交前本地运行测试：

\`\`\`bash
# 运行所有文档测试
./vendor/bin/phpunit tests/Documentation/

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
