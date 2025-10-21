<?php

declare(strict_types=1);

namespace kuiper\di;

trait ComponentTrait
{
    private \ReflectionClass $componentClass;

    public function getComponentClass(): \ReflectionClass
    {
        return $this->componentClass;
    }

    public function setComponentClass(\ReflectionClass $componentClass): void
    {
        $this->componentClass = $componentClass;
    }
}
