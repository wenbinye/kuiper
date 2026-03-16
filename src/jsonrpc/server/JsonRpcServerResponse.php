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

namespace kuiper\jsonrpc\server;

use kuiper\jsonrpc\core\JsonRpcProtocol;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponse;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;

class JsonRpcServerResponse extends RpcResponse
{
    private ?StreamInterface $body = null;

    public function __construct(
        RpcRequestInterface $request,
        private readonly StreamFactoryInterface $streamFactory,
    ) {
        parent::__construct($request);
    }

    public function withBody(StreamInterface $body): static
    {
        $copy = clone $this;
        $copy->body = $body;

        return $copy;
    }

    public function getBody(): StreamInterface
    {
        if (null === $this->body) {
            if (JsonRpcProtocol::EXTENDED_VERSION === $this->getRequest()->getExtendedVersion()) {
                $this->body = $this->streamFactory->createStream(JsonRpcProtocol::encode([
                    JsonRpcProtocol::EXTENDED => JsonRpcProtocol::EXTENDED_VERSION,
                    JsonRpcProtocol::JSONRPC => JsonRpcProtocol::VERSION,
                    JsonRpcProtocol::ID => $this->getRequest()->getRequestId(),
                    JsonRpcProtocol::RESULT => $this->getResult(),
                ]));
            } else {
                $this->body = $this->streamFactory->createStream(JsonRpcProtocol::encode([
                    JsonRpcProtocol::JSONRPC => JsonRpcProtocol::VERSION,
                    JsonRpcProtocol::ID => $this->getRequest()->getRequestId(),
                    JsonRpcProtocol::RESULT => $this->getResult()[0],
                ]));
            }
        }

        return $this->body;
    }

    /**
     * @return mixed
     */
    protected function getResult(): mixed
    {
        return $this->getRequest()->getRpcMethod()->getResult();
    }
}
