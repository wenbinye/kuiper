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

namespace kuiper\rpc\fixtures;

use kuiper\rpc\client\RpcResponseFactoryInterface;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponse;
use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\transporter\message\TransportResponseInterface;

class RpcResponseFactory implements RpcResponseFactoryInterface
{
    private mixed $result = null;

    public function setResult(mixed $result): void
    {
        $this->result = $result;
    }

    public function createResponse(RpcRequestInterface $request, TransportResponseInterface $response): RpcResponseInterface
    {
        $rpcResponse = new RpcResponse($request);

        return $rpcResponse->withResult(['result' => $this->result]);
    }
}
