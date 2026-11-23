<?php

declare(strict_types=1);

namespace kuiper\runtime;

use Nyholm\Psr7Server\ServerRequestCreator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Symfony\Component\Runtime\RunnerInterface;

/**
 * 普通 PHP SAPI（php -S、php-fpm、FrankenPHP classic 模式）的 PSR-15 runner.
 */
class Psr15Runner implements RunnerInterface
{
    public function __construct(
        private readonly RequestHandlerInterface $handler,
        private readonly ServerRequestCreator $requestCreator,
    ) {
    }

    public function run(): int
    {
        $request = $this->requestCreator->fromGlobals();
        $response = $this->handler->handle($request);
        $this->emit($response);

        return 0;
    }

    private function emit(ResponseInterface $response): void
    {
        $statusCode = $response->getStatusCode();
        http_response_code($statusCode);
        foreach ($response->getHeaders() as $name => $values) {
            foreach ($values as $value) {
                header(sprintf('%s: %s', $name, $value), false, $statusCode);
            }
        }
        echo (string) $response->getBody();
    }
}
