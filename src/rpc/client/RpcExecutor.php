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

use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\middleware\MiddlewareSupport;
use kuiper\rpc\RpcRequestHandlerInterface;

class RpcExecutor implements RpcExecutorInterface
{
    use MiddlewareSupport;

    public function __construct(
        private readonly RpcRequestHandlerInterface $requestHandler,
        private readonly RpcRequestInterface $request,
        array $middlewares,
    ) {
        $this->middlewares = $middlewares;
    }

    public function mapRequest(callable $callback): self
    {
        return new self($this->requestHandler, $callback($this->request), $this->middlewares);
    }

    /**
     * @return RpcRequestInterface
     */
    public function getRequest(): RpcRequestInterface
    {
        return $this->request;
    }

    /**
     * {@inheritDoc}
     */
    public function execute(): array
    {
        RpcRequestHolder::push($this->request);
        try {
            $response = $this->buildMiddlewareStack($this->requestHandler)->handle($this->request);

            return $response->getRequest()->getRpcMethod()->getResult();
        } finally {
            RpcRequestHolder::pop();
        }
    }
}
