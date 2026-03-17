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
 * 传输层响应接口.
 *
 * 抽象了 HTTP、TCP 等不同传输协议的响应对象
 */
interface TransportResponseInterface
{
    /**
     * 获取响应内容.
     */
    public function getContent(): string;

    /**
     * 获取元数据（如 HTTP headers、trace info 等）.
     */
    public function getMetadata(): array;

    /**
     * 返回不可变的副本，包含新的元数据.
     */
    public function withMetadata(array $metadata): static;
}
