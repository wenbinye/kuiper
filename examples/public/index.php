<?php

use kuiper\Application;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Container\ContainerInterface;

require_once dirname(__DIR__, 1).'/vendor/autoload_runtime.php';

return function (ContainerInterface $container) {
    return $container->get(RequestHandlerInterface::class);
};
