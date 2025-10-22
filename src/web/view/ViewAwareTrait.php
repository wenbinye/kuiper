<?php

declare(strict_types=1);

namespace kuiper\web\view;

trait ViewAwareTrait
{
    protected ?ViewInterface $view = null;

    public function setView(ViewInterface $view): void
    {
        $this->view = $view;
    }
}
