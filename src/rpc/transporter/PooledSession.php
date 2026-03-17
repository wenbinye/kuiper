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

use kuiper\rpc\codec\RpcDecoderInterface;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponse;
use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\transporter\message\TransportRequestInterface;
use kuiper\rpc\transporter\message\TransportResponseInterface;
use kuiper\swoole\pool\PoolInterface;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use Psr\Log\NullLogger;

class PooledSession implements SessionInterface, LoggerAwareInterface
{
    use LoggerAwareTrait;

    private bool $closed = false;
    private ?RpcResponseInterface $rpcResponse = null;

    public function __construct(
        private readonly PoolInterface $pool,
        private readonly TransporterInterface $transporter,
        private readonly SessionInterface $session,
        private ?RpcDecoderInterface $decoder = null,
    ) {
        $this->logger = new NullLogger();
    }

    public function send(TransportRequestInterface $request): void
    {
        if ($this->closed) {
            throw new \RuntimeException('Cannot send to a closed session');
        }
        $this->session->send($request);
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

    public function recv(): TransportResponseInterface
    {
        if ($this->closed) {
            throw new \RuntimeException('Cannot recv from a closed session');
        }

        return $this->session->recv();
    }

    public function getRpcResponse(RpcRequestInterface $request): RpcResponseInterface
    {
        if (null === $this->rpcResponse) {
            $transportResponse = $this->recv();
            $rpcResponse = new RpcResponse($request);

            if (null !== $this->decoder) {
                $this->rpcResponse = $this->decoder->decode($transportResponse, $rpcResponse);
            } else {
                $data = json_decode($transportResponse->getContent(), true);
                if (isset($data['error'])) {
                    $this->rpcResponse = $rpcResponse->withError(new \RuntimeException($data['error']['message'] ?? 'Unknown error'));
                } else {
                    $this->rpcResponse = $rpcResponse->withResult($data['result'] ?? []);
                }
            }
        }

        return $this->rpcResponse;
    }

    public function isClosed(): bool
    {
        return $this->closed;
    }
}
