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

namespace kuiper\rpc\message;

class RpcResponse implements RpcResponseInterface
{
    private array $result = [];
    private ?\Throwable $error = null;

    public function __construct(
        private readonly RpcRequestInterface $request,
    ) {
    }

    public function getRequest(): RpcRequestInterface
    {
        return $this->request;
    }

    public function getResult(): array
    {
        return $this->result;
    }

    public function withResult(array $result): static
    {
        $new = clone $this;
        $new->result = $result;

        return $new;
    }

    public function getError(): ?\Throwable
    {
        return $this->error;
    }

    public function withError(\Throwable $error): static
    {
        $new = clone $this;
        $new->error = $error;

        return $new;
    }

    public function serialize(): string
    {
        return json_encode([
            'result' => $this->result,
            'error' => $this->error ? [
                'class' => get_class($this->error),
                'message' => $this->error->getMessage(),
                'code' => $this->error->getCode(),
            ] : null,
        ], JSON_THROW_ON_ERROR);
    }
}
