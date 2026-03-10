<?php
declare(strict_types=1);

namespace kuiper\Documentation;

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
