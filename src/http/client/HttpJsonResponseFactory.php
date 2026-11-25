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

namespace kuiper\http\client;

use kuiper\rpc\client\RpcResponseFactoryInterface;
use kuiper\rpc\client\RpcResponseNormalizer;
use kuiper\rpc\message\RpcMethodInterface;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponse;
use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\transporter\message\TransportResponseInterface;

class HttpJsonResponseFactory implements RpcResponseFactoryInterface
{
    /**
     * DefaultResponseParser constructor.
     */
    public function __construct(
        private readonly RpcResponseNormalizer $normalizer,
        private readonly ?string $node = null,
    ) {
    }

    public function createResponse(RpcRequestInterface $request, mixed $result): RpcResponseInterface
    {
        if (!$result instanceof TransportResponseInterface) {
            return new RpcResponse($request, is_array($result) ? $result : [$result]);
        }

        try {
            $method = $request->getRpcMethod()->withResult($this->buildResult($request->getRpcMethod(), $result));
        } catch (\InvalidArgumentException $e) {
            throw new \RuntimeException('Parse response result fail', 0, $e);
        }

        return new RpcResponse($request->withRpcMethod($method));
    }

    public function createErrorResponse(RpcRequestInterface $request, \Throwable $error): RpcResponseInterface
    {
        return new RpcResponse($request, [], $error);
    }

    protected function buildResult(RpcMethodInterface $method, TransportResponseInterface $transportResponse): array
    {
        $metadata = $transportResponse->getMetadata();
        $contentType = $metadata['headers']['content-type'] ?? $metadata['headers']['Content-Type'] ?? '';
        if (false !== stripos($contentType, 'application/json')) {
            $data = json_decode($transportResponse->getContent(), true);

            return $this->parse($method, $data);
        }

        return [null];
    }

    /**
     * @param RpcMethodInterface $method
     * @param array              $data
     *
     * @return null[]
     */
    protected function parse(RpcMethodInterface $method, array $data): array
    {
        if (null !== $this->node && isset($data[$this->node])) {
            $data = $data[$this->node];
        }

        return $this->normalizer->normalize([$data]);
    }

    /**
     * @return string|null
     */
    public function getNode(): ?string
    {
        return $this->node;
    }

    /**
     * @return RpcResponseNormalizer
     */
    public function getNormalizer(): RpcResponseNormalizer
    {
        return $this->normalizer;
    }
}
