<?php

declare(strict_types=1);

namespace kuiper\demo;

use kuiper\di\attribute\Bean;
use kuiper\di\attribute\Configuration;
use kuiper\helper\ConfigAwareInterface;
use kuiper\helper\ConfigAwareTrait;
use kuiper\rpc\server\JsonRpcHttpRequestHandler;

#[Configuration]
class DemoConfiguration implements ConfigAwareInterface
{
    use ConfigAwareTrait;

    #[Bean]
    public function jsonRpcMiddleware(JsonRpcHttpRequestHandler $handler): JsonRpcMiddleware
    {
        return new JsonRpcMiddleware(
            $handler,
            $this->config->getString('application.rpc.server.path', '/rpc')
        );
    }
}
