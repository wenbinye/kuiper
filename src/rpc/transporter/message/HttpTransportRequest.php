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

use Psr\Http\Message\RequestInterface;

/**
 * HTTP 传输层请求实现.
 *
 * 包装 PSR-7 RequestInterface 为传输层请求
 */
class HttpTransportRequest implements HttpTransportRequestInterface
{
    private array $metadata;

    public function __construct(
        private readonly RequestInterface $request,
    ) {
        $this->metadata = $request->getHeaders();
    }

    public function getContent(): string
    {
        return (string) $this->request->getBody();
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

    /**
     * 获取原始 PSR-7 请求对象.
     */
    public function getHttpRequest(): RequestInterface
    {
        return $this->request;
    }
}
