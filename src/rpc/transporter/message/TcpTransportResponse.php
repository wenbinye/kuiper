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

namespace kuiper\rpc\transporter\message;

/**
 * TCP 传输层响应实现.
 *
 * 用于 TCP 协议的响应，将字符串内容包装为传输层响应
 */
class TcpTransportResponse implements TransportResponseInterface
{
    private array $metadata;

    public function __construct(
        private readonly string $content,
    ) {
        $this->metadata = [];
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function withMetadata(array $metadata): static
    {
        $new = clone $this;
        $new->metadata = $metadata;

        return $new;
    }
}
