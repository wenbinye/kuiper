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
use kuiper\rpc\codec\CodecRegistry;
use kuiper\rpc\exception\ConnectionException;
use kuiper\rpc\exception\RequestException as RpcRequestException;
use kuiper\rpc\exception\TimedOutException;
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\transporter\message\HttpTransportResponse;
use kuiper\rpc\transporter\message\TransportRequestInterface;
use kuiper\rpc\transporter\message\TransportResponseInterface;

class GuzzleHttpTransporter implements TransporterInterface
{
    private CodecRegistry $codecRegistry;

    public function __construct(
        private readonly ClientInterface $httpClient,
        ?CodecRegistry $codecRegistry = null,
    ) {
        $this->codecRegistry = $codecRegistry ?? $this->createDefaultCodecRegistry();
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

            $encoder = $this->codecRegistry->getEncoder('jsonrpc');
            $transportRequest = $encoder->encode($request);

            // Convert transport request to PSR-7 request
            $psr7Request = new Request('POST', $uri, [], $transportRequest->getContent());

            $psr7Response = $this->httpClient->send($psr7Request);

            // Wrap PSR-7 response in transport response
            $transportResponse = new HttpTransportResponse($psr7Response);

            return new SimpleSession($transportResponse, $this->codecRegistry->getDecoder('jsonrpc'));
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

    public function send(TransportRequestInterface $transportRequest): TransportResponseInterface
    {
        try {
            $endpoint = $this->resolveEndpointFromMetadata($transportRequest->getMetadata());
            $uri = 'http://'.$endpoint->getHost();
            if ($endpoint->getPort() > 0) {
                $uri .= ':'.$endpoint->getPort();
            }

            // Convert transport request to PSR-7 request
            $psr7Request = new Request('POST', $uri, [], $transportRequest->getContent());

            $psr7Response = $this->httpClient->send($psr7Request);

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

    private function resolveEndpointFromMetadata(array $metadata): Endpoint
    {
        if (isset($metadata['endpoint'])) {
            $endpoint = $metadata['endpoint'];
            if ($endpoint instanceof Endpoint) {
                return $endpoint;
            }
            if (is_string($endpoint)) {
                return Endpoint::fromString($endpoint);
            }
        }
        throw new \RuntimeException('Endpoint not found in transport request metadata');
    }

    private function createDefaultCodecRegistry(): CodecRegistry
    {
        $registry = new CodecRegistry();
        $registry->register(
            'jsonrpc',
            new \kuiper\rpc\codec\JsonRpcEncoder(),
            new \kuiper\rpc\codec\JsonRpcDecoder(),
        );

        return $registry;
    }
}
