<?php

declare(strict_types=1);

namespace kuiper\di\attribute;

/**
 * 仅当配置项存在（且可选地等于指定值）时注册该 Bean.
 */
#[\Attribute(\Attribute::TARGET_METHOD)]
final class ConditionalOnProperty
{
    public function __construct(
        public readonly string $name,
        public readonly mixed $hasValue = null,
    ) {
    }
}
