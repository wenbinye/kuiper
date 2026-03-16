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
use GuzzleHttp\Psr7\Request;
use kuiper\rpc\exception\ConnectionException;
use kuiper\rpc\exception\RequestException as RpcRequestException;
use kuiper\rpc\exception\TimedOutException;
use kuiper\rpc\message\RpcRequestInterface;

class GuzzleHttpTransporter implements TransporterInterface
{
    public function __construct(private readonly ClientInterface $httpClient)
    {
    }

    public function close(): void
    {
    }

    public function createSession(RpcRequestInterface $request): SessionInterface
    {
        try {
            $endpoint = $request->getEndpoint();
            $uri = 'http://'.$endpoint->getHost();
            if ($endpoint->getPort() > 0) {
                $uri .= ':'.$endpoint->getPort();
            }
            $psr7Request = new Request('POST', $uri, [], $request->serialize());

            return new SimpleSession($this->httpClient->send($psr7Request));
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
