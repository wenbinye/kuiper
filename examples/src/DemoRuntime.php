<?php

declare(strict_types=1);

namespace kuiper\demo;

use Psr\Http\Server\RequestHandlerInterface;
use Symfony\Component\Runtime\RunnerInterface;

/**
 * 应用运行时.
 *
 * 在 FrankenPHP worker 模式下使用常驻内存的 worker runner，
 * 其它场景（php -S、php-fpm、frankenphp 普通模式）沿用 kuiper 默认 runtime。
 */
class DemoRuntime extends \kuiper\runtime\Runtime
{
    public function getRunner(?object $application): RunnerInterface
    {
        if ($application instanceof RequestHandlerInterface && (bool) ($_SERVER['FRANKENPHP_WORKER'] ?? false)) {
            return new FrankenPhpWorkerRunner(
                $application,
                (int) ($_SERVER['FRANKENPHP_LOOP_MAX'] ?? $_ENV['FRANKENPHP_LOOP_MAX'] ?? 500)
            );
        }

        return parent::getRunner($application);
    }
}
