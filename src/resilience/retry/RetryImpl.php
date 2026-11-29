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

namespace kuiper\resilience\retry;

use kuiper\event\EventDispatcherAwareInterface;
use kuiper\event\EventDispatcherAwareTrait;
use kuiper\resilience\core\Clock;
use kuiper\resilience\core\Counter;
use kuiper\resilience\core\CounterFactory;
use kuiper\resilience\retry\event\RetryOnError;
use kuiper\resilience\retry\event\RetryOnIgnoredError;
use kuiper\resilience\retry\event\RetryOnRetry;
use kuiper\resilience\retry\event\RetryOnSuccess;
use kuiper\resilience\retry\exception\MaxRetriesExceededException;

/**
 * 重试器的默认实现.
 *
 * 重试之间的等待由注入的 {@see Clock} 负责，因此在 Swoole 协程环境下可以注入协程版的 Clock，
 * 从而避免阻塞整个 worker。
 */
class RetryImpl implements Retry, EventDispatcherAwareInterface
{
    use EventDispatcherAwareTrait;

    /**
     * 已经尝试的次数（不含第一次调用时为 0）.
     */
    private int $numOfAttempts = 0;

    private readonly Counter $succeededAfterRetryCounter;

    private readonly Counter $succeededWithoutRetryCounter;

    private readonly Counter $failedAfterRetryCounter;

    private readonly Counter $failedWithoutRetryCounter;

    private ?\Throwable $lastException = null;

    public function __construct(
        private readonly string $name,
        private readonly RetryConfig $config,
        private readonly Clock $clock,
        CounterFactory $counterFactory,
    ) {
        $this->succeededAfterRetryCounter = $counterFactory->create($this->name.'.succeeded_retry');
        $this->succeededWithoutRetryCounter = $counterFactory->create($this->name.'.succeeded');
        $this->failedAfterRetryCounter = $counterFactory->create($this->name.'.failed_retry');
        $this->failedWithoutRetryCounter = $counterFactory->create($this->name.'.failed');
    }

    /**
     * 重试器的名称.
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * 重试配置.
     */
    public function getConfig(): RetryConfig
    {
        return $this->config;
    }

    /**
     * 已经尝试的次数.
     */
    public function getNumOfAttempts(): int
    {
        return $this->numOfAttempts;
    }

    /**
     * 最后一次遇到的异常.
     */
    public function getLastException(): ?\Throwable
    {
        return $this->lastException;
    }

    /**
     * {@inheritDoc}
     */
    public function decorate(callable $call): callable
    {
        return function (...$args) use ($call): mixed {
            $this->reset();
            while (true) {
                try {
                    $result = $call(...$args);
                } catch (\Throwable $e) {
                    // onError 内部要么抛出异常，要么等待后继续重试
                    $this->onError($e);
                    continue;
                }
                if ($this->onResult($result)) {
                    continue;
                }
                $this->onComplete();

                return $result;
            }
        };
    }

    /**
     * {@inheritDoc}
     */
    public function call(callable $call, ...$args): mixed
    {
        return $this->decorate($call)(...$args);
    }

    /**
     * 重置本次调用的状态.
     */
    public function reset(): void
    {
        $this->numOfAttempts = 0;
        $this->lastException = null;
    }

    /**
     * {@inheritDoc}
     */
    public function getMetrics(): RetryMetrics
    {
        return new RetryMetricsImpl(
            $this->succeededAfterRetryCounter->get(),
            $this->succeededWithoutRetryCounter->get(),
            $this->failedAfterRetryCounter->get(),
            $this->failedWithoutRetryCounter->get()
        );
    }

    /**
     * 调用正常结束时的统计与事件分发.
     */
    protected function onComplete(): void
    {
        $currentNumOfAttempts = $this->numOfAttempts;
        if ($currentNumOfAttempts > 0 && $currentNumOfAttempts < $this->config->getMaxAttempts()) {
            // 重试之后成功
            $this->succeededAfterRetryCounter->increment();
            $this->dispatch(new RetryOnSuccess($this, $currentNumOfAttempts, $this->lastException));

            return;
        }
        if ($currentNumOfAttempts >= $this->config->getMaxAttempts()) {
            // 达到最大次数，结果依然不满足重试条件
            $this->failedAfterRetryCounter->increment();
            $this->dispatch(new RetryOnError($this, $currentNumOfAttempts, $this->lastException));
            if ($this->config->isFailAfterMaxAttempts()) {
                throw new MaxRetriesExceededException(sprintf('Max attempts %d reached for retry "%s"', $this->config->getMaxAttempts(), $this->name), 0, $this->lastException);
            }

            return;
        }
        // 首次调用就成功
        $this->succeededWithoutRetryCounter->increment();
    }

    /**
     * 判断返回值是否需要重试，需要重试时完成计数、等待与事件分发.
     */
    protected function onResult(mixed $result): bool
    {
        $retryOnResult = $this->config->getRetryOnResult();
        if (null === $retryOnResult) {
            return false;
        }
        if (!(bool) call_user_func($retryOnResult, $this, $result)) {
            return false;
        }
        $currentNumberOfAttempts = ++$this->numOfAttempts;
        if ($currentNumberOfAttempts >= $this->config->getMaxAttempts()) {
            return false;
        }
        $this->waitIntervalAfterFailure($currentNumberOfAttempts, null, $result);

        return true;
    }

    /**
     * 处理调用抛出的异常.
     *
     * @throws \Throwable 不需要重试或者重试次数耗尽时抛出
     */
    protected function onError(\Throwable $exception): void
    {
        if (!$this->config->shouldRetryOnException($exception)) {
            // 不属于重试类型，直接抛出
            $this->failedWithoutRetryCounter->increment();
            $this->dispatch(new RetryOnIgnoredError($this, $exception));
            throw $exception;
        }
        $this->lastException = $exception;
        $currentNumOfAttempts = ++$this->numOfAttempts;
        if ($currentNumOfAttempts >= $this->config->getMaxAttempts()) {
            $this->failedAfterRetryCounter->increment();
            $this->dispatch(new RetryOnError($this, $currentNumOfAttempts, $exception));
            if ($this->config->isFailAfterMaxAttempts()) {
                throw new MaxRetriesExceededException(sprintf('Max attempts %d reached for retry "%s"', $this->config->getMaxAttempts(), $this->name), 0, $exception);
            }
            throw $exception;
        }
        $this->waitIntervalAfterFailure($currentNumOfAttempts, $exception, null);
    }

    /**
     * 等待下一次重试.
     */
    private function waitIntervalAfterFailure(int $numOfAttempts, ?\Throwable $exception, mixed $result): void
    {
        $interval = $this->config->getRetryInterval($numOfAttempts, $exception, $result);
        $this->dispatch(new RetryOnRetry($this, $numOfAttempts, $interval, $exception, $result));
        $this->clock->sleep($interval);
    }

    /**
     * 分发事件，未设置事件分发器时忽略.
     */
    private function dispatch(object $event): void
    {
        $this->eventDispatcher?->dispatch($event);
    }
}
