<?php

declare(strict_types=1);

namespace kuiper\runtime;

use Nyholm\Psr7Server\ServerRequestCreator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Symfony\Component\Runtime\RunnerInterface;

/**
 * FrankenPHP worker 模式 runner：容器只初始化一次，循环处理请求.
 */
class FrankenPhpWorkerRunner implements RunnerInterface
{
    public function __construct(
        private readonly RequestHandlerInterface $handler,
        private readonly ServerRequestCreator $requestCreator,
        private readonly int $loopMax = 500,
    ) {
    }

    public function run(): int
    {
        if (!function_exists('frankenphp_handle_request')) {
            throw new \RuntimeException('frankenphp_handle_request() is not available. Run this script with FrankenPHP worker mode.');
        }

        ignore_user_abort(true);

        /** @var callable(callable): bool $handleRequest */
        $handleRequest = 'frankenphp_handle_request';

        $loops = 0;
        do {
            $keepRunning = $handleRequest(function (): void {
                $request = $this->requestCreator->fromGlobals();
                $response = $this->handler->handle($request);
                $this->emit($response);
            });

            gc_collect_cycles();
        } while ($keepRunning && (0 >= $this->loopMax || ++$loops < $this->loopMax));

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
