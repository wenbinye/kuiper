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

namespace kuiper\rpc\codec;

use kuiper\rpc\HasRequestIdInterface;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\transporter\Endpoint;
use kuiper\rpc\transporter\message\TcpTransportRequest;
use kuiper\rpc\transporter\message\TransportRequestInterface;

/**
 * JSON-RPC 2.0 协议编码器.
 */
class JsonRpcEncoder implements RpcEncoderInterface
{
    private int $defaultRequestId = 1;

    public function setDefaultRequestId(int $requestId): void
    {
        $this->defaultRequestId = $requestId;
    }

    public function encode(RpcRequestInterface $request): TransportRequestInterface
    {
        $method = $request->getRpcMethod();
        $serviceLocator = $method->getServiceLocator();

        $requestId = $this->defaultRequestId;
        if ($request instanceof HasRequestIdInterface) {
            $requestId = $request->getRequestId();
        }

        $data = [
            'jsonrpc' => '2.0',
            'method' => $serviceLocator->getName().'.'.$method->getMethodName(),
            'params' => $method->getArguments(),
            'id' => $requestId,
        ];

        $transportRequest = new TcpTransportRequest(json_encode($data, JSON_THROW_ON_ERROR));

        // Include endpoint in metadata for transporter
        $endpoint = $request->getEndpoint();
        if (null !== $endpoint) {
            $transportRequest = $transportRequest->withMetadata(['endpoint' => (string) $endpoint]);
        }

        return $transportRequest;
    }
}
