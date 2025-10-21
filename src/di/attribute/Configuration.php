<?php

declare(strict_types=1);

namespace kuiper\di\attribute;

use kuiper\di\Component;
use kuiper\di\ComponentTrait;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class Configuration implements Component
{
    use ComponentTrait;

    /**
     * Configuration constructor.
     *
     * @param string[] $dependsOn
     */
    public function __construct(private readonly array $dependsOn = [])
    {
    }

    /**
     * @return string[]
     */
    public function getDependsOn(): array
    {
        return $this->dependsOn;
    }
}
