# 弹性组件（Resilience）

熔断器与重试器，用于保护服务调用不受下游故障的级联影响。从 v0.8 的
`kuiper/resilience` 独立模块重新并入框架，命名空间与类名保持
`kuiper\resilience\*` 不变。

## 模块结构

```
src/resilience/
├── ResilienceConfiguration.php   # 容器装配（自动注册）
├── middleware/                    # 基于 resilience 的客户端中间件
│   ├── CircuitBreaker.php
│   └── Retry.php
├── core/                          # 时钟 / 计数器 / 滑动窗口指标
├── circuitbreaker/                # 熔断器（状态机、状态存储、指标、事件）
└── retry/                         # 重试器（退避策略、指标、事件）
```

## 熔断器

五态状态机：`CLOSED`（正常）→ `OPEN`（熔断，拒绝调用）→ `HALF_OPEN`（探测恢复），
外加运维用的 `FORCED_OPEN`（强制熔断）与 `DISABLED`（禁用统计）。

触发条件基于**失败率 + 滑动窗口**，而不是简单失败计数：

| 配置 | 默认值 | 说明 |
|---|---|---|
| `failure_rate_threshold` | 50 | 失败率阈值（百分比） |
| `sliding_window_type` | `count_based` | 窗口类型：`count_based`（最近 N 次调用）/ `time_based`（最近 N 秒） |
| `sliding_window_size` | 100 | 窗口大小 |
| `minimum_number_of_calls` | 100 | 最少调用数：样本不足时**不会**触发熔断（避免低流量误熔断） |
| `slow_call_rate_threshold` | 100 | 慢调用率阈值 |
| `slow_call_duration_threshold` | 10000 | 超过该毫秒数的调用记为慢调用 |
| `wait_interval_in_open_state` | 60000 | OPEN 状态等待毫秒数 |
| `permitted_number_of_calls_in_half_open_state` | 10 | 半开状态允许的探测请求数 |
| `record_exceptions` | `[]` | 计为失败的异常类型列表 |
| `ignore_exceptions` | `[]` | 忽略的异常类型列表（既不算失败也不算成功） |

默认忽略 `RpcResponseException` 与 `InvalidArgumentException`——请求本身有错
（参数不对、业务校验失败）重试与熔断都没有意义。

### 直接使用

```php
use kuiper\resilience\circuitbreaker\CircuitBreakerFactory;

$circuitBreaker = $container->get(CircuitBreakerFactory::class)->create('demo.DemoService');

$result = $circuitBreaker->call(function () {
    return callRemoteService();
});
```

熔断打开时抛出
`kuiper\resilience\circuitbreaker\exception\CallNotPermittedException`，
调用方可捕获它做降级。

### 作为中间件

```php
use kuiper\resilience\middleware\CircuitBreaker;

// 客户端中间件配置（application.rpc.default.middlewares 或 services[].middlewares）
'middlewares' => [CircuitBreaker::class],
```

按服务的 ServiceLocator 名称区分熔断器实例；与
`kuiper\rpc\client\middleware\CircuitBreaker`（轻量版，仅失败计数）相比，
本中间件支持失败率判定、慢调用检测、最少调用数门槛与状态共享，推荐使用。

## 重试器

```php
use kuiper\resilience\retry\RetryFactory;

$retry = $container->get(RetryFactory::class)->create('demo.DemoService::getUser');

$result = $retry->call(function () {
    return callRemoteService();
});
```

| 配置 | 默认值 | 说明 |
|---|---|---|
| `max_attempts` | 3 | 最大尝试次数（含首次） |
| `wait_duration` | 500 | 基础等待毫秒数 |
| `interval_function` | `exponential_backoff` | 退避函数：等待 = `min(max_interval, wait_duration × 2^attempts)` |
| `max_interval` | 10000 | 等待上限毫秒数 |
| `jitter` | 0.1 | 随机抖动比例（0–1），在计算出的等待时间上施加 `[1-jitter, 1+jitter]` 的随机因子，避免多客户端同步重试形成风暴 |
| `retry_exceptions` | `[]` | 可重试的异常类型列表 |
| `ignore_exceptions` | `[]` | 命中即不重试、直接抛出 |
| `fail_after_max_attempts` | false | 达到上限后抛 `MaxRetriesExceededException`（否则返回最后一次结果） |

作为中间件：`kuiper\resilience\middleware\Retry`，按「服务名::方法名」区分
重试实例，可为不同方法配置不同策略（配置键为 `default` 段 + 服务名::方法名 段）。

等待时间通过可注入的 `Clock` 完成而非 `usleep`：Swoole 协程环境下不会阻塞
其它协程。

## 状态存储与分布式

熔断状态默认按环境选择 `StateStore` 实现：

- 有 Swoole：`SwooleTableStateStore`——同一进程的多个 worker 共享熔断状态
- 无 Swoole：`InMemoryStateStore`——仅本进程

需要**跨机器**共享熔断状态时，自行注册 `RedisStateStore`：

```php
$builder->addDefinitions([
    StateStore::class => \DI\autowire(\kuiper\resilience\circuitbreaker\RedisStateStore::class)
        ->constructorParameter('redis', new \Redis(['host' => 'redis-host'])),
]);
```

## 事件

熔断器与重试器都会向 `Psr\EventDispatcher\EventDispatcherInterface` 分发事件：

- 熔断：`CircuitBreakerOnError` / `OnSuccess` / `OnIgnoredError` /
  `OnFailureRateExceeded` / `OnSlowCallRateExceeded` / `OnStateTransition`
- 重试：`RetryOnError` / `OnSuccess` / `OnIgnoredError` / `OnRetry`
  （含尝试次数、等待间隔、最后一次异常）

可实现 `kuiper\event\EventListenerInterface` 或 `#[EventListener]` 订阅，
接入 OTel 指标或告警。
