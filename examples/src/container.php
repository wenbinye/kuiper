<?php

return [
    'component_scan' => [
       'kuiper\\demo'
    ],
    'configuration' => [
        \kuiper\logger\LoggerConfiguration::class,
        \kuiper\reflection\ReflectionConfiguration::class,
        \kuiper\console\ConsoleApplicationConfiguration::class,
        \kuiper\web\WebConfiguration::class
    ]
];