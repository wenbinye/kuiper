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

use Psr\Http\Message\ResponseInterface;

/**
 * HTTP 传输层响应实现.
 *
 * 包装 PSR-7 ResponseInterface 为传输层响应
 */
class HttpTransportResponse implements TransportResponseInterface
{
    private array $metadata;

    public function __construct(
        private readonly ResponseInterface $response,
    ) {
        $this->metadata = $response->getHeaders();
    }

    public function getContent(): string
    {
        return (string) $this->response->getBody();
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
     * 获取原始 PSR-7 响应对象.
     */
    public function getHttpResponse(): ResponseInterface
    {
        return $this->response;
    }
}
