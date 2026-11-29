<?php

/*
 * This file is part of the Kuiper package.
 *
 * (c) Ye Wenbin <wenbinye@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace kuiper\helper;

function env(string $name, ?string $default = null): ?string
{
    // php-fpm / php -S 等非 CLI SAPI 的 variables_order 默认不含 E,
    // 环境变量只在 getenv() 可见, 超全局数组里没有 — 最后回落 getenv()
    $value = $_ENV[$name] ?? $_SERVER[$name] ?? (getenv($name) ?: null);
    if (null === $value) {
        return $default;
    }

    return is_scalar($value) ? (string) $value : $default;
}

function describe_error(\Throwable $error): string
{
    return sprintf('%s: %s in %s:%d', get_class($error), $error->getMessage(), $error->getFile(), $error->getLine());
}
