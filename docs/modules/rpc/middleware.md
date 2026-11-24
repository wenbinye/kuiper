# RPC 中间件

RPC 中间件使用与 Web 中间件类似的 `process(request, handler)` 模型，
但操作的是 `RpcRequestInterface` / `RpcResponseInterface`。

## 1. 接口

```php
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\middleware\MiddlewareInterface;
use kuiper\rpc\RpcRequestHandlerInterface;

interface MiddlewareInterface
{
    public function process(
        RpcRequestInterface $request,
        RpcRequestHandlerInterface $handler
    ): RpcResponseInterface;
}
```

客户端和服务端共用该接口。

## 2. MiddlewareStack

`MiddlewareStack` 按数组顺序执行：

```php
$stack = new MiddlewareStack([
    new AccessLog(),
    new Retry(),
], $finalHandler);

$stack->handle($request);
```

执行顺序：

```text
AccessLog (before)
  → Retry (before)
    → finalHandler
  → Retry (after)
→ AccessLog (after)
```

即**数组下标 0 的中间件在最外层，最先执行**。

## 3. 客户端中间件

`RpcExecutorFactory` 的第二个参数是中间件数组：

```php
$executorFactory = new RpcExecutorFactory(
    $handler,
    [
        new AddRequestReferer(),
        new Retry(maxAttempts: 3),
        new CircuitBreaker('demo.DemoService'),
        new AccessLog('rpc.access'),
    ]
);
```

### AccessLog

```php
new AccessLog('rpc.access');
```

记录：

- endpoint
- service / method
- `total_duration_ms`
- success
- error message

`duration` 的语义取决于中间件位置：

- 放在最靠近 transport 的位置：反映传输 + 编解码耗时
- 放在外层：包含其它中间件耗时

需要 `LoggerAwareInterface` 注入 logger。

### Retry

```php
new Retry(
    maxAttempts: 3,
    waitMs: 100,
    idempotentPatterns: ['get*', 'find*']
);
```

- 仅对 `ConnectionException` / `RequestException` 重试
- 指数退避：`waitMs * attempt`
- 默认 `idempotentPatterns: ['*']`，即所有方法都重试
- 空数组表示不重试任何方法
- 支持通配符 `*`

> 对非幂等方法（如 `create`）应谨慎配置。

### CircuitBreaker

```php
new CircuitBreaker(
    serviceName: 'demo.DemoService',
    failureThreshold: 5,
    recoveryTimeout: 30,
    metrics: $metrics
);
```

状态：

- `CLOSED`：正常
- `OPEN`：失败次数达到阈值，直接拒绝
- `HALF_OPEN`：恢复超时后允许有限探测

支持 `CircuitBreakerMetricsInterface` 导出：

- `onSuccess`
- `onFailure`
- `onCallNotPermitted`
- `onStateTransition`

Swoole 协程环境下使用 `Swoole\Coroutine\Channel` 作为互斥锁；非 Swoole 环境无锁。

### NormalizeArguments

```php
new NormalizeArguments($normalizer);
```

使用 `NormalizerInterface` 再次规范化请求参数；`normalizer` 为 `null` 时直接透传。

### AddRequestReferer

为请求属性生成并写入：

- `RpcContext::TRACE_ID`
- `RpcContext::SPAN_ID`

如果请求已有值则保留。

### NamespaceAsHost

把 `ServiceLocator::getNamespace()` 写入请求属性 `rpc.host`，用于基于 namespace
的 host 路由扩展。

### ServiceDiscovery

服务发现中间件，详见 [服务发现](/modules/rpc/service-discovery)。

## 4. 服务端中间件

通过配置注册：

```php
'application' => [
    'rpc' => [
        'server' => [
            'middleware' => [
                \App\rpc\middleware\LoggingMiddleware::class,
            ],
        ],
    ],
],
```

`RpcServerConfiguration` 会把类名从容器中取出并添加到
`RpcServerRpcRequestHandler`。

也可以手动添加：

```php
$handler = new RpcServerRpcRequestHandler($registry, $responseFactory);
$handler->addMiddleware(new LoggingMiddleware());
```

### 执行语义

- 业务异常会穿过中间件，可被服务端中间件捕获/上报
- 协议级错误（服务不存在、方法不存在、参数错误）在 `serve()` 内直接返回，
  不经过外层中间件

## 5. 自定义中间件

### 客户端

```php
use kuiper\rpc\message\RpcRequestInterface;
use kuiper\rpc\message\RpcResponseInterface;
use kuiper\rpc\middleware\MiddlewareInterface;
use kuiper\rpc\RpcRequestHandlerInterface;

class RequestIdMiddleware implements MiddlewareInterface
{
    public function process(
        RpcRequestInterface $request,
        RpcRequestHandlerInterface $handler
    ): RpcResponseInterface {
        $request = $request->withAttribute('request.id', bin2hex(random_bytes(8)));

        return $handler->handle($request);
    }
}
```

### 服务端

```php
class TimingMiddleware implements MiddlewareInterface
{
    public function process(
        RpcRequestInterface $request,
        RpcRequestHandlerInterface $handler
    ): RpcResponseInterface {
        $start = microtime(true);
        try {
            return $handler->handle($request);
        } finally {
            error_log(sprintf(
                '%s.%s took %.2fms',
                $request->getRpcMethod()->getServiceLocator()->getName(),
                $request->getRpcMethod()->getMethodName(),
                (microtime(true) - $start) * 1000
            ));
        }
    }
}
```

## 6. 中间件工厂

`kuiper\rpc\middleware\MiddlewareFactoryInterface` 和
`AbstractMiddlewareFactory` 提供了按优先级创建中间件的扩展点：

```php
class MyMiddlewareFactory extends AbstractMiddlewareFactory
{
    public function create(ContainerInterface $container): MiddlewareInterface
    {
        return new MyMiddleware();
    }
}
```

优先级通过构造参数 `priority` 指定；数字越小越靠前。

## 7. 当前限制

- `RpcClientConfiguration` 生成的代理默认不加载客户端中间件。
- 需要中间件时，请手动构造 `RpcExecutorFactory`，或覆盖对应接口的代理定义。
- 服务端中间件通过 `application.rpc.server.middleware` 配置，按数组顺序执行。
