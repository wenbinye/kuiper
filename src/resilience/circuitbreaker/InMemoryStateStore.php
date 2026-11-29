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
 * 进程内熔断状态存储.
 *
 * 状态只在本进程内共享：Swoole 多 worker 场景请用
 * {@see SwooleTableStateStore}，跨机器请用 {@see RedisStateStore}。
 */
final class InMemoryStateStore implements StateStore
{
    /**
     * 名称 → 状态.
     *
     * @var array<string, State>
     */
    private array $states = [];

    /**
     * 名称 → 进入 OPEN 状态的时间戳（毫秒）.
     *
     * @var array<string, int>
     */
    private array $openAt = [];

    /**
     * {@inheritDoc}
     */
    public function getState(string $name): State
    {
        return $this->states[$name] ?? State::CLOSED;
    }

    /**
     * {@inheritDoc}
     */
    public function setState(string $name, State $state): void
    {
        $this->states[$name] = $state;
        if (State::OPEN === $state) {
            $this->openAt[$name] = (int) (microtime(true) * 1000);
        } else {
            unset($this->openAt[$name]);
        }
    }

    /**
     * {@inheritDoc}
     */
    public function getOpenAt(string $name): int
    {
        return $this->openAt[$name] ?? 0;
    }

    /**
     * {@inheritDoc}
     */
    public function clear(string $name): void
    {
        unset($this->states[$name], $this->openAt[$name]);
    }
}
