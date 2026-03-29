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

use kuiper\rpc\exception\ConnectionException;
use kuiper\rpc\transporter\message\TcpTransportRequest;
use kuiper\rpc\transporter\message\TcpTransportResponse;
use kuiper\rpc\transporter\message\TransportRequestInterface;
use kuiper\rpc\transporter\message\TransportResponseInterface;

/**
 * TCP transporter using native socket functions with 4-byte big-endian length prefix protocol.
 */
class SocketTcpTransporter implements TransporterInterface
{
    /** @var resource|null */
    private mixed $socket = null;

    public function __construct(
        private readonly Endpoint $endpoint,
    ) {
    }

    public function close(): void
    {
        if (null !== $this->socket) {
            socket_close($this->socket);
            $this->socket = null;
        }
    }

    public function send(TransportRequestInterface $request): TransportResponseInterface
    {
        if (!$request instanceof TcpTransportRequest) {
            throw new \InvalidArgumentException('SocketTcpTransporter requires TcpTransportRequest');
        }

        if (null === $this->socket) {
            $this->connect();
        }

        return $this->sendDirect($this->socket, $request);
    }

    /**
     * Send request using an already-established socket connection.
     *
     * @param resource $socket
     */
    public function sendDirect(mixed $socket, TransportRequestInterface $request): TransportResponseInterface
    {
        $content = $request->getContent();
        $packed = pack('N', strlen($content)).$content;

        if (!socket_write($socket, $packed, strlen($packed))) {
            throw new ConnectionException($this, 'Failed to write to socket');
        }

        $responseBody = $this->recvResponse($socket);

        return new TcpTransportResponse($responseBody);
    }

    private function connect(): void
    {
        $socket = @socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
        if (false === $socket) {
            throw new ConnectionException($this, 'Failed to create socket');
        }

        $timeout = $this->endpoint->getConnectTimeout() ?? 5.0;
        socket_set_option($socket, SOL_SOCKET, SO_SNDTIMEO, ['sec' => (int) $timeout, 'usec' => (int) (($timeout - (int) $timeout) * 1000000)]);
        socket_set_option($socket, SOL_SOCKET, SO_RCVTIMEO, ['sec' => (int) $timeout, 'usec' => (int) (($timeout - (int) $timeout) * 1000000)]);

        if (!@socket_connect($socket, $this->endpoint->getHost(), $this->endpoint->getPort())) {
            $error = socket_last_error($socket);
            socket_close($socket);
            throw new ConnectionException($this, "Failed to connect to {$this->endpoint->getHost()}:{$this->endpoint->getPort()}, error code: {$error}");
        }

        $this->socket = $socket;
    }

    /**
     * Receive response from socket: read 4-byte big-endian length, then body.
     *
     * @param resource $socket
     */
    private function recvResponse(mixed $socket): string
    {
        $header = @socket_read($socket, 4, PHP_BINARY_READ);
        if (false === $header || strlen($header) < 4) {
            throw new ConnectionException($this, 'Failed to read response length header');
        }

        $lengthData = unpack('Nlen', $header);
        $length = $lengthData['len'];

        $response = '';
        $remaining = $length;
        while ($remaining > 0) {
            $chunk = @socket_read($socket, min($remaining, 65536), PHP_BINARY_READ);
            if (false === $chunk || '' === $chunk) {
                throw new ConnectionException($this, 'Connection closed while reading response body');
            }
            $response .= $chunk;
            $remaining -= strlen($chunk);
        }

        return $response;
    }
}
