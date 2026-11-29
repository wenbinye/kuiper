<?php

declare(strict_types=1);

namespace kuiper\Documentation;

use kuiper\Documentation\Support\DocumentationGuardrailTestCase;

/**
 * rpc 模块文档的执行级防线.
 */
final class RpcDocumentationGuardrailTest extends DocumentationGuardrailTestCase
{
    protected function module(): string
    {
        return 'rpc';
    }
}
