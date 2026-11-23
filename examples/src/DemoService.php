<?php

declare(strict_types=1);

namespace kuiper\demo;

use kuiper\rpc\attribute\RpcService;

#[RpcService(ns: 'demo', service: 'demo.DemoService', version: '1.0')]
class DemoService
{
    public function hello(string $name = 'world'): string
    {
        return sprintf('Hello, %s!', $name);
    }

    public function add(int $a, int $b): int
    {
        return $a + $b;
    }

    /**
     * @return string[]
     */
    public function methods(): array
    {
        return ['hello', 'add', 'methods', 'now'];
    }

    public function now(): string
    {
        return (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM);
    }
}
