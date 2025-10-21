<?php

declare(strict_types=1);

namespace kuiper\di\attribute;

use kuiper\di\Component;
use kuiper\di\ComponentTrait;

#[\Attribute(\Attribute::TARGET_CLASS)]
class Service implements Component
{
    use ComponentTrait;
}
