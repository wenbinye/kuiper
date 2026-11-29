<?php

declare(strict_types=1);

namespace kuiper\Documentation;

use kuiper\Documentation\Support\DocumentationGuardrailTestCase;

/**
 * swoole 模块文档的执行级防线.
 */
final class SwooleDocumentationGuardrailTest extends DocumentationGuardrailTestCase
{
    protected function module(): string
    {
        return 'swoole';
    }
}
