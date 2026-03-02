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

namespace kuiper\rpc\transporter;

use kuiper\swoole\pool\PoolInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use Psr\Log\NullLogger;

class PooledSession implements SessionInterface, LoggerAwareInterface
{
    use LoggerAwareTrait;

    private bool $closed = false;

    public function __construct(
        private readonly PoolInterface $pool,
        private readonly TransporterInterface $transporter,
        private readonly SessionInterface $session,
    ) {
        $this->logger = new NullLogger();
    }

    public function close(): void
    {
        // 防止重复关闭
        if ($this->closed) {
            return;
        }

        $this->closed = true;

        try {
            $this->session->close();
        } catch (\Throwable $e) {
            // 记录错误但不阻止连接释放
            $this->logger?->warning('Failed to close pooled session', [
                'exception' => $e::class,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        } finally {
            // 确保连接总是被释放回池，即使 close() 失败
            try {
                $this->pool->release($this->transporter);
            } catch (\Throwable $e) {
                // 连接释放也失败，记录严重错误
                $this->logger?->error('Failed to release transporter to pool', [
                    'exception' => $e::class,
                    'message' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }
    }

    public function recv(): ResponseInterface
    {
        if ($this->closed) {
            throw new \RuntimeException('Cannot recv from a closed session');
        }

        return $this->session->recv();
    }

    public function isClosed(): bool
    {
        return $this->closed;
    }
}
