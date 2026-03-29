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

class RpcExecutor implements RpcExecutorInterface
{
    use MiddlewareSupport;

    public function __construct(
        private readonly RequestHandlerInterface $requestHandler,
        private readonly RpcRequestInterface $request,
        array $middlewares = [],
    ) {
        $this->middlewares = $middlewares;
    }

    public function execute(): mixed
    {
        $response = $this->buildMiddlewareStack($this->requestHandler)->handle($this->request);

        $error = $response->getError();
        if (null !== $error) {
            throw $error;
        }

        $result = $response->getRequest()->getRpcMethod()->getResult();

        return $result[0] ?? null;
    }
}
