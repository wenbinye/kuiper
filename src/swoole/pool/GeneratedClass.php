<?php

declare(strict_types=1);

namespace kuiper\swoole\pool;

/**
 * Represents a dynamically generated proxy class.
 * Used by ProxyGenerator to return generated class information.
 */
class GeneratedClass
{
    public function __construct(
        private readonly string $className,
        private readonly string $code,
    ) {
    }

    /**
     * Get the fully qualified class name of the generated proxy.
     */
    public function getClassName(): string
    {
        return $this->className;
    }

    /**
     * Get the PHP source code of the generated proxy class.
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * Evaluate the generated PHP code to define the proxy class.
     * Skips evaluation if the class already exists.
     */
    public function eval(): void
    {
        if (!class_exists($this->className, false)) {
            eval($this->code);
        }
    }
}
