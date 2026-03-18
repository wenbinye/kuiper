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

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use kuiper\rpc\exception\ConnectionException;
use kuiper\rpc\exception\RequestException as RpcRequestException;
use kuiper\rpc\exception\TimedOutException;
use kuiper\rpc\transporter\message\HttpTransportRequestInterface;
use kuiper\rpc\transporter\message\HttpTransportResponse;
use kuiper\rpc\transporter\message\TransportRequestInterface;
use kuiper\rpc\transporter\message\TransportResponseInterface;

class GuzzleHttpTransporter implements TransporterInterface
{
    public function __construct(
        private readonly ClientInterface $httpClient,
    ) {
    }

    public function close(): void
    {
    }

    public function send(TransportRequestInterface $transportRequest): TransportResponseInterface
    {
        if (!($transportRequest instanceof HttpTransportRequestInterface)) {
            throw new \InvalidArgumentException('Only HttpTransportRequestInterface instances are supported');
        }
        try {
            /**
             * @var HttpTransportRequestInterface
             */
            $psr7Response = $this->httpClient->send($transportRequest->getHttpRequest());

            // Wrap PSR-7 response in transport response
            return new HttpTransportResponse($psr7Response);
        } catch (ConnectException|RequestException $e) {
            if (str_contains($e->getMessage(), 'Operation timed out')) {
                throw new TimedOutException($this, $e->getMessage(), $e->getCode(), $e);
            }
            if ($e instanceof ConnectException) {
                throw new ConnectionException($this, $e->getMessage(), $e->getCode(), $e);
            }

            throw new RpcRequestException($e->getMessage(), $e->getCode(), $e);
        }
    }
}
