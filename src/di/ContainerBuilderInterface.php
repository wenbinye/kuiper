<?php

declare(strict_types=1);

namespace kuiper\di;

use Psr\Container\ContainerInterface;

interface ContainerBuilderInterface
{
    public function build(): ContainerInterface;
}
