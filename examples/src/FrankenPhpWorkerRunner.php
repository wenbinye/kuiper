<?php

declare(strict_types=1);

namespace kuiper\demo;

use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Symfony\Component\Runtime\RunnerInterface;

/**
 * FrankenPHP worker 模式 runner.
 *
 * FrankenPHP worker 模式下脚本常驻内存，每个请求通过 frankenphp_handle_request
 * 回调处理。这里为每个请求重新从超全局变量构建 PSR-7 请求并输出响应。
 */
class FrankenPhpWorkerRunner implements RunnerInterface
{
    public function __construct(
        private readonly RequestHandlerInterface $handler,
        private readonly int $loopMax = 500,
    ) {
    }

    public function run(): int
    {
        if (!function_exists('frankenphp_handle_request')) {
            throw new \RuntimeException('frankenphp_handle_request() is not available. Run this script with FrankenPHP worker mode.');
        }

        ignore_user_abort(true);

        $psr17Factory = new Psr17Factory();
        $requestCreator = new ServerRequestCreator($psr17Factory, $psr17Factory, $psr17Factory, $psr17Factory);

        /** @var callable(callable): bool $handleRequest */
        $handleRequest = 'frankenphp_handle_request';

        $loops = 0;
        do {
            $keepRunning = $handleRequest(function () use ($requestCreator): void {
                $request = $requestCreator->fromGlobals();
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
