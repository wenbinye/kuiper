<?php

declare(strict_types=1);

namespace kuiper\demo;

use kuiper\rpc\server\JsonRpcHttpRequestHandler;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * 在 Web 框架中暴露 POST /rpc 作为 JSON-RPC 端点.
 */
class JsonRpcMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly JsonRpcHttpRequestHandler $handler,
        private readonly string $path = '/rpc',
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ('POST' === $request->getMethod() && $this->path === $request->getUri()->getPath()) {
            return $this->handler->handle($request);
        }

        return $handler->handle($request);
    }
}
