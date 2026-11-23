<?php

declare(strict_types=1);

return [
    'application' => [
        'web' => [
            'middleware' => [
                kuiper\demo\JsonRpcMiddleware::class,
            ],
        ],
    ],
];
