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

namespace kuiper\otel;

use OpenTelemetry\API\Metrics\MeterInterface;
use OpenTelemetry\API\Metrics\Noop\NoopMeter;
use OpenTelemetry\API\Trace\NoopTracer;
use OpenTelemetry\API\Trace\TracerInterface;
use OpenTelemetry\Context\Propagation\TextMapPropagatorInterface;
use OpenTelemetry\SDK\Metrics\MeterProviderInterface;
use OpenTelemetry\SDK\Trace\TracerProviderInterface;

/**
 * OTel 运行时持有者与门面.
 *
 * 一个进程一个实例（容器 Bean），同时以静态实例的方式暴露给无法走
 * 依赖注入的埋点场景（Guzzle 中间件闭包、Redis 子类等）。
 *
 * 未启用 OTel 时 tracer/meter 返回 Noop 实现，且所有埋点入口先做
 * `Telemetry::isEnabled()` 短路检查，保证零开销。
 */
final class Telemetry
{
    private static ?self $instance = null;

    /**
     * @param TextMapPropagatorInterface $propagator W3C tracecontext 传播器
     */
    public function __construct(
        private readonly bool $enabled,
        private readonly ?TracerProviderInterface $tracerProvider,
        private readonly ?MeterProviderInterface $meterProvider,
        private readonly ?MetricScheduler $metricScheduler,
        private readonly TextMapPropagatorInterface $propagator,
        private readonly bool $tracesEnabled = true,
        private readonly bool $metricsEnabled = true,
    ) {
    }

    /**
     * 替换静态实例；容器创建 Bean 时调用.
     */
    public static function setInstance(?self $telemetry): void
    {
        self::$instance = $telemetry;
    }

    public static function getInstance(): ?self
    {
        return self::$instance;
    }

    /**
     * OTel 是否启用；埋点入口用这个做短路检查.
     */
    public static function isEnabled(): bool
    {
        return null !== self::$instance && self::$instance->enabled;
    }

    public function isStarted(): bool
    {
        return $this->enabled;
    }

    public function isTracingEnabled(): bool
    {
        return $this->enabled && $this->tracesEnabled;
    }

    public function isMetricsEnabled(): bool
    {
        return $this->enabled && $this->metricsEnabled;
    }

    public function getMetricScheduler(): ?MetricScheduler
    {
        return $this->metricScheduler;
    }

    public function tracer(string $instrumentationScope = 'kuiper'): TracerInterface
    {
        if (!$this->isTracingEnabled() || null === $this->tracerProvider) {
            return new NoopTracer();
        }

        return $this->tracerProvider->getTracer($instrumentationScope, null, null);
    }

    public function meter(string $instrumentationScope = 'kuiper'): MeterInterface
    {
        if (!$this->isMetricsEnabled() || null === $this->meterProvider) {
            return new NoopMeter();
        }

        return $this->meterProvider->getMeter($instrumentationScope, null, null);
    }

    public function propagator(): TextMapPropagatorInterface
    {
        return $this->propagator;
    }

    /**
     * 把当前上下文的 trace 传播头（traceparent 等）注入数组载体，
     * 供写入 PSR-7 请求头或 RPC 请求属性.
     *
     * @return array<string, string>
     */
    public function injectIntoCarrier(): array
    {
        $carrier = [];
        $this->propagator->inject($carrier);

        return self::stringifyCarrier($carrier);
    }

    /**
     * @param mixed $carrier 传播器可能写入任意类型的载体，这里显式收窄
     *
     * @return array<string, string>
     */
    private static function stringifyCarrier(mixed $carrier): array
    {
        $headers = [];
        if (is_array($carrier)) {
            foreach ($carrier as $name => $value) {
                if (is_string($name) && is_string($value)) {
                    $headers[$name] = $value;
                }
            }
        }

        return $headers;
    }

    /**
     * 立即触发一次指标导出.
     */
    public function flushMetrics(): bool
    {
        return $this->metricScheduler?->flush() ?? true;
    }

    /**
     * 强制冲刷 trace 并导出剩余指标，之后 Provider 不再可用.
     */
    public function shutdown(): bool
    {
        $success = true;
        if (null !== $this->metricScheduler && !$this->metricScheduler->shutdown()) {
            $success = false;
        }
        if (null !== $this->tracerProvider && !$this->tracerProvider->shutdown()) {
            $success = false;
        }
        if (null !== $this->meterProvider && !$this->meterProvider->shutdown()) {
            $success = false;
        }

        return $success;
    }
}
