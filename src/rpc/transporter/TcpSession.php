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
use kuiper\rpc\transporter\message\TcpTransportResponse;
use kuiper\rpc\transporter\message\TransportRequestInterface;
use kuiper\rpc\transporter\message\TransportResponseInterface;

class TcpSession implements SessionInterface
{
    private ?RpcResponseInterface $rpcResponse = null;

    private ?TransportRequestInterface $lastRequest = null;

    public function __construct(
        private readonly AbstractTcpTransporter $transporter,
        private ?RpcDecoderInterface $decoder = null,
    ) {
    }

    public function close(): void
    {
    }

    public function send(TransportRequestInterface $request): void
    {
        $this->lastRequest = $request;
        $this->transporter->doSend($request->getContent());
    }

    public function recv(): TransportResponseInterface
    {
        $response = $this->transporter->recv();

        return new TcpTransportResponse((string) $response->getBody());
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
}
