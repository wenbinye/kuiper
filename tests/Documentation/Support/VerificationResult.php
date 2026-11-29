<?php

declare(strict_types=1);

namespace kuiper\Documentation\Support;

/**
 * 单个代码块的校验结果.
 */
final class VerificationResult
{
    /**
     * @param list<string> $problems   校验发现的问题
     * @param string|null  $skipReason 无法校验时的原因（可校验时为 null）
     */
    private function __construct(
        public readonly array $problems,
        public readonly ?string $skipReason,
    ) {
    }

    /**
     * @param list<string> $problems
     */
    public static function checked(array $problems): self
    {
        return new self($problems, null);
    }

    /**
     * 代码块无法校验——必须带原因，不允许静默放过.
     */
    public static function skipped(string $reason): self
    {
        return new self([], $reason);
    }

    public function isChecked(): bool
    {
        return null === $this->skipReason;
    }

    public function isSkipped(): bool
    {
        return null !== $this->skipReason;
    }
}
