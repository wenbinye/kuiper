<?php
declare(strict_types=1);

namespace kuiper\Documentation;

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
