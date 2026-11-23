<?php

declare(strict_types=1);

return [
    'component_scan' => [
        'kuiper\\demo',
    ],
    'configuration' => [
        kuiper\logger\LoggerConfiguration::class,
        kuiper\reflection\ReflectionConfiguration::class,
        kuiper\console\ConsoleApplicationConfiguration::class,
        kuiper\rpc\RpcServerConfiguration::class,
        kuiper\demo\DemoConfiguration::class,
        kuiper\web\WebConfiguration::class,
    ],
];
