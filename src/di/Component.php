<?php

declare(strict_types=1);

namespace kuiper\di;

interface Component
{
    public function getComponentClass(): \ReflectionClass;

    public function setComponentClass(\ReflectionClass $componentClass): void;
}
