<?php

declare(strict_types=1);

namespace kuiper\di;

class Component
{
    public function __construct(
        private readonly object $componentAttribute,
        private readonly \ReflectionClass $componentClass,
    ) {
    }

    public function getComponentAttribute(): object
    {
        return $this->componentAttribute;
    }

    public function getComponentClass(): \ReflectionClass
    {
        return $this->componentClass;
    }
}
