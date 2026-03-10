#!/usr/bin/env php
<?php

use Psr\Container\ContainerInterface;

require_once dirname(__DIR__, 1).'/vendor/autoload_runtime.php';

return function (ContainerInterface $container) {
    return $container->get(\Symfony\Component\Console\Application::class);
};
