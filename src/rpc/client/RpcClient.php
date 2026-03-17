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

namespace kuiper\rpc\client;

use kuiper\rpc\codec\CodecInterface;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\RpcRequestHandlerInterface;
use kuiper\rpc\transporter\Closable;
use kuiper\rpc\transporter\TransporterInterface;

class RpcClient implements RpcRequestHandlerInterface, Closable
{
    public function __construct(
        private readonly TransporterInterface $transporter,
        private readonly RpcResponseFactoryInterface $responseFactory,
        private readonly CodecInterface $codec,
    ) {
    }

    /**
     * @return TransporterInterface
     */
    public function getTransporter(): TransporterInterface
    {
        return $this->transporter;
    }

    public function close(): void
    {
        $this->transporter->close();
    }

    /**
     * @return RpcResponseFactoryInterface
     */
    public function getResponseFactory(): RpcResponseFactoryInterface
    {
        return $this->responseFactory;
    }

    /**
     * {@inheritDoc}
     */
    public function handle(RpcRequestInterface $request): RpcResponseInterface
    {
        $transportRequest = $this->codec->encode($request);
        $transportResponse = $this->transporter->send($transportRequest);

        return $this->responseFactory->createResponse($request, $transportResponse);
    }
}
