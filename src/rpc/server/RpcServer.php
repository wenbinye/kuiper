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

namespace kuiper\rpc\server;

use kuiper\rpc\client\RequestHandlerInterface;
use kuiper\rpc\codec\CodecRegistry;
use kuiper\rpc\transporter\message\TransportRequestInterface;
use kuiper\rpc\transporter\message\TransportResponseInterface;

class RpcServer
{
    public function __construct(
        private readonly CodecRegistry $codecRegistry,
        private readonly RequestHandlerInterface $requestHandler,
    ) {
    }

    public function handle(TransportRequestInterface $transportRequest): TransportResponseInterface
    {
        $protocol = $this->detectProtocol($transportRequest);
        $serialization = $this->detectSerialization($transportRequest);

        $codec = $this->codecRegistry->getRequestCodec($protocol, $serialization);
        if (null === $codec) {
            throw new \RuntimeException("No codec found for protocol: {$protocol}, serialization: {$serialization}");
        }

        $rpcRequest = $codec->decodeRequest($transportRequest);
        $rpcResponse = $this->requestHandler->handle($rpcRequest);

        return $codec->encodeResponse($rpcResponse);
    }

    private function detectProtocol(TransportRequestInterface $request): string
    {
        if ($request instanceof \kuiper\rpc\transporter\message\HttpTransportRequest) {
            return 'http';
        }
        if ($request instanceof \kuiper\rpc\transporter\message\TcpTransportRequest) {
            return 'tcp';
        }

        return 'http';
    }

    private function detectSerialization(TransportRequestInterface $request): string
    {
        return 'jsonrpc';
    }
}
