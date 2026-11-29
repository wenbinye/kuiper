<?php

declare(strict_types=1);

namespace kuiper\Documentation;

use kuiper\Documentation\Support\DocCodeBlockExtractor;
use kuiper\Documentation\Support\DocumentationVerifier;
use kuiper\Documentation\Support\SymbolIndex;

/**
 * di 模块「容器配置」文档的执行级防线.
 *
 * 早期版本的这个测试只做 `php -l`，且引用了**不存在的** `container.md`，
 * 因此永远处于 skip 状态——文档漂移无人发现。
 *
 * 现在它：
 *
 * 1. 指向真实存在的 `modules/di/container-config.md`；
 * 2. 文档缺失时**直接失败**（不再 skip）；
 * 3. 用符号级验证器检查代码块，而不只是语法检查。
 */
final class DiContainerTest extends DocumentationTestBase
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
        // 注意：文件名是 container-config.md，不是 container.md——
        // 原先写成 container.md 导致该测试永远 skip，等于没有防线。
        $docFile = $this->getDocsPath('modules/di/container-config.md');

        $this->assertFileExists($docFile, "文档文件不存在: {$docFile}");

        $markdown = file_get_contents($docFile);
        $this->assertIsString($markdown);

        $extractor = new DocCodeBlockExtractor();
        $blocks = $extractor->extract($markdown, 'modules/di/container-config.md');

        $this->assertNotEmpty($blocks, '文档应包含至少一个代码示例');

        $verifier = new DocumentationVerifier(
            new SymbolIndex(dirname(__DIR__, 2).'/src')
        );

        foreach ($blocks as $block) {
            $result = $verifier->verify($block);

            if ($result->isSkipped()) {
                // 无法校验的片段必须写明原因，不允许静默放过
                $this->assertNotNull(
                    $result->skipReason,
                    sprintf('代码块 %s 被跳过但未给出原因', $block->location())
                );
                continue;
            }

            $this->assertSame(
                [],
                $result->problems,
                sprintf('代码块 %s 存在问题：%s', $block->location(), implode('；', $result->problems))
            );
        }
    }
}
