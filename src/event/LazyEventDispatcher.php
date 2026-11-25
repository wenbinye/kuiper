<?php

declare(strict_types=1);

namespace kuiper\event;

/**
 * 延迟注册事件监听器的分发器.
 *
 * v0.9 没有容器构建完成后的 boot 阶段，监听器改为首次 dispatch 时注册。
 * 这样监听器可以在自己的构造/注入过程中安全地获取已就绪的 dispatcher，
 * 避免 EventDispatcherAwareInterface 造成的硬循环依赖。
 */
final class LazyEventDispatcher implements AsyncEventDispatcherInterface
{
    private bool $initialized = false;

    /**
     * @param \Closure(): void $initializer
     */
    public function __construct(
        private readonly AsyncEventDispatcher $delegate,
        private readonly \Closure $initializer,
    ) {
    }

    public function dispatch(object $event): object
    {
        $this->initialize();

        return $this->delegate->dispatch($event);
    }

    public function dispatchAsync(object $event): void
    {
        $this->initialize();
        $this->delegate->dispatchAsync($event);
    }

    public function getDelegateEventDispatcher(): \Psr\EventDispatcher\EventDispatcherInterface
    {
        return $this->delegate->getDelegateEventDispatcher();
    }

    private function initialize(): void
    {
        if ($this->initialized) {
            return;
        }

        // 初始化成功后再置位；失败时保持未初始化，下次 dispatch 可重试
        ($this->initializer)();
        $this->initialized = true;
    }
}
