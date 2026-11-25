<?php

declare(strict_types=1);

namespace kuiper\di\attribute;

/**
 * 仅当指定类/接口存在时注册该 Bean.
 */
#[\Attribute(\Attribute::TARGET_METHOD)]
final class ConditionalOnClass
{
    public function __construct(public readonly string $className)
    {
    }
}
