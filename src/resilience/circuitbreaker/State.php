<?php

/*
 * This file is part of the Kuiper package.
 *
 * (c) Ye Wenbin <wenbinye@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace kuiper\resilience\circuitbreaker;

/**
 * 熔断器状态.
 */
enum State: int
{
    /**
     * 关闭状态，正常放行请求.
     */
    case CLOSED = 0;

    /**
     * 打开状态，直接拒绝请求.
     */
    case OPEN = 1;

    /**
     * 半开状态，放行少量探测请求.
     */
    case HALF_OPEN = 2;

    /**
     * 禁用状态，熔断器完全不生效.
     */
    case DISABLED = 3;

    /**
     * 强制打开状态，始终拒绝请求.
     */
    case FORCED_OPEN = 4;

    /**
     * 当前状态允许转换到的下一批状态.
     *
     * @return State[]
     */
    public function nextTransitions(): array
    {
        return match ($this) {
            self::CLOSED => [self::OPEN],
            self::HALF_OPEN => [self::OPEN, self::CLOSED],
            self::OPEN => [self::HALF_OPEN],
            default => [],
        };
    }

    /**
     * 是否允许转换到指定状态.
     */
    public function canTransitionTo(State $nextState): bool
    {
        $next = $this->nextTransitions();
        if (empty($next)) {
            return true;
        }

        return in_array($nextState, $next, true);
    }
}
