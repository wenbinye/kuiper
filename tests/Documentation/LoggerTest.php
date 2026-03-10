<?php
declare(strict_types=1);

namespace kuiper\Documentation;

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
