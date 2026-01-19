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

namespace kuiper\swoole\exception;

use kuiper\swoole\pool\PoolInterface;

/**
 * Exception thrown when connection pool timeout occurs.
 */
class PoolTimeoutException extends PoolException
{
    public function __construct(
        PoolInterface $pool,
        private readonly float $timeout,
    ) {
        $stats = $pool instanceof \kuiper\swoole\pool\PoolStatisticsInterface
            ? $pool->getStatistics()
            : [];

        $message = sprintf(
            'Connection pool "%s" timeout after %.2fs',
            $pool->getName(),
            $timeout
        );

        if (!empty($stats)) {
            $message .= sprintf(
                '. Active: %d, Idle: %d, Waiting: %d, Max: %d, Avg wait: %.4fs',
                $stats['active_connections'] ?? 0,
                $stats['idle_connections'] ?? 0,
                $stats['waiting_coroutines'] ?? 0,
                $stats['max_connections'] ?? 0,
                $stats['average_wait_time'] ?? 0
            );
        }

        parent::__construct($message);
    }

    public function getTimeout(): float
    {
        return $this->timeout;
    }
}
