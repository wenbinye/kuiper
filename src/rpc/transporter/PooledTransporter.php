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

use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\transporter\message\TransportRequestInterface;
use kuiper\rpc\transporter\message\TransportResponseInterface;
use kuiper\swoole\pool\PoolInterface;

class PooledTransporter implements TransporterInterface
{
    public function __construct(private readonly PoolInterface $pool)
    {
    }

    public function close(): void
    {
        $this->pool->close();
    }

    /**
     * @deprecated 使用 send() 方法代替，将在 2.0 版本移除
     */
    public function createSession(RpcRequestInterface $request): SessionInterface
    {
        $conn = $this->pool->take();
        $session = $conn->createSession($request);

        return new PooledSession($this->pool, $conn, $session);
    }

    public function send(TransportRequestInterface $request): TransportResponseInterface
    {
        $conn = $this->pool->take();
        try {
            return $conn->send($request);
        } finally {
            $this->pool->release($conn);
        }
    }
}
