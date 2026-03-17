<?php

declare(strict_types=1);

namespace kuiper\rpc\client;

use kuiper\rpc\codec\CodecInterface;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponse;
use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\RpcRequestHandlerInterface;
use kuiper\rpc\transporter\TransporterInterface;

class DefaultRequestHandler implements RpcRequestHandlerInterface
{
    public function __construct(
        private readonly TransporterInterface $transporter,
        private readonly CodecInterface $codec,
    ) {
    }

    public function handle(RpcRequestInterface $request): RpcResponseInterface
    {
        $transportResponse = $this->transporter->send($this->codec->encode($request));

        return $this->codec->decode($transportResponse, new RpcResponse($request));
    }
}
