# 异常类型参考

本文档列出了 Kuiper 框架中主要的异常类型及其使用场景。

## 目录

- [异常层次结构](#异常层次结构)
- [DI 容器异常](#di-容器异常)
- [Web 框架异常](#web-框架异常)
- [RPC 框架异常](#rpc-框架异常)
- [缓存模块异常](#缓存模块异常)
- [反射模块异常](#反射模块异常)
- [Swoole 模块异常](#swoole-模块异常)
- [数据库模块异常](#数据库模块异常)
- [序列化异常](#序列化异常)

## 异常层次结构

```
\Exception
└── kuiper\di\exception\Exception
    ├── DefinitionException
    │   ├── BeanNotFoundException
    │   └── CircularDependencyException
    └── ContainerException

\RuntimeException
└── kuiper\web\exception\WebRequestException
    ├── HttpCsrfTokenException
    ├── UnauthorizedException
    ├── HttpRateLimitExceededException
    └── RedirectException

\RuntimeException
└── kuiper\rpc\exception\RequestException
    ├── ClientException
    │   ├── CommunicationException
    │   │   ├── ConnectFailedException
    │   │   ├── ConnectionClosedException
    │   │   ├── TimedOutException
    │   │   └── CannotResolveEndpointException
    │   ├── InvalidRequestException
    │   │   ├── InvalidMethodException
    │   │   └── InvalidParameterException
    │   └── BadResponseException
    └── ServerException
        ├── ServiceNotFoundException
        └── AuthenticationException
```

## DI 容器异常

### DefinitionException

容器定义异常，当容器配置或 Bean 定义有误时抛出。

**命名空间**: `kuiper\di\exception`

**使用场景**：
- Bean 定义不存在
- 依赖解析失败
- 配置类加载失败

**示例**:

```php
try {
    $service = $container->get('nonExistentService');
} catch (DefinitionException $e) {
    echo "Service not found: " . $e->getMessage();
}
```

### BeanNotFoundException

Bean 未找到异常，继承自 DefinitionException。

**命名空间**: `kuiper\di\exception`

**使用场景**：
- 请求的 Bean 在容器中不存在
- 自动注入的依赖无法解析

**示例**:

```php
use kuiper\di\attribute\Service;
#[Service]
class UserService
{
    public function __construct(
        private UserRepository $repository  // 如果 Repository 不存在
    ) {
    }
}

// 抛出 BeanNotFoundException
```

### CircularDependencyException

循环依赖异常，当检测到循环依赖时抛出。

**命名空间**: `kuiper\di\exception`

**使用场景**：
- A 依赖 B，B 又依赖 A
- 复杂的依赖链形成闭环

**示例**:

```php
use kuiper\di\attribute\Component;
#[Component]
class A
{
    public function __construct(private B $b) {}
}

#[Component]
class B
{
    public function __construct(private A $a) {}  // 循环依赖
}

// 抛出 CircularDependencyException
```

**解决方案**：使用中间服务或延迟注入

### ContainerException

容器通用异常，容器操作失败时抛出。

**命名空间**: `kuiper\di\exception`

**使用场景**：
- 容器构建失败
- 容器状态异常

## Web 框架异常

### WebRequestException

Web 请求异常基类。

**命名空间**: `kuiper\web\exception`

**子类**:
- HttpCsrfTokenException
- UnauthorizedException
- HttpRateLimitExceededException
- RedirectException

### HttpCsrfTokenException

CSRF 令牌验证失败异常。

**命名空间**: `kuiper\web\exception`

**使用场景**：
- POST 请求缺少 CSRF 令牌
- CSRF 令牌验证失败

**示例**:

```php
#[Controller]
class OrderController
{
    #[CsrfToken]
    #[PostMapping("/orders")]
    public function create(RequestInterface $request): ResponseInterface
    {
        // 如果 CSRF 令牌无效，抛出 HttpCsrfTokenException
    }
}
```

### UnauthorizedException

未授权访问异常。

**命名空间**: `kuiper\web\exception`

**使用场景**：
- 用户未登录访问受保护资源
- 用户权限不足

**示例**:

```php
#[LoginOnly]
#[GetMapping("/profile")]
public function profile(): ResponseInterface
{
    // 如果用户未登录，抛出 UnauthorizedException
}
```

### HttpRateLimitExceededException

请求频率超限异常。

**命名空间**: `kuiper\web\exception`

**使用场景**：
- 请求频率超过限制
- 触发限流规则

**示例**:

```php
#[RateLimit(limit: 10, window: 60)]
#[PostMapping("/api/sms")]
public function sendSms(RequestInterface $request): ResponseInterface
{
    // 如果超过限流，抛出 HttpRateLimitExceededException
}
```

### RedirectException

重定向异常。

**命名空间**: `kuiper\web\exception`

**使用场景**：
- 需要重定向到其他 URL
- 登录后跳转

**示例**:

```php
#[GetMapping("/old-path")]
public function oldPath(): void
{
    throw new RedirectException('/new-path');
}
```

### SessionNotStartException

会话未启动异常。

**命名空间**: `kuiper\web\exception`

**使用场景**：
- 尝试访问会话数据但会话未启动

### ViewException

视图渲染异常。

**命名空间**: `kuiper\web\exception`

**使用场景**：
- 模板文件不存在
- 模板渲染失败

## RPC 框架异常

### RequestException

RPC 请求异常基类。

**命名空间**: `kuiper\rpc\exception`

**子类**:
- ClientException
- ServerException

### ClientException

RPC 客户端异常。

**命名空间**: `kuiper\rpc\exception`

**子类**:
- CommunicationException
- InvalidRequestException
- BadResponseException

### CommunicationException

通信异常。

**命名空间**: `kuiper\rpc\exception`

**子类**:
- ConnectFailedException
- ConnectionClosedException
- TimedOutException
- CannotResolveEndpointException

**使用场景**：
- 无法连接到 RPC 服务
- 连接中断
- 请求超时

**示例**:

```php
use kuiper\rpc\exception\CommunicationException;

try {
    $response = $rpcClient->call('user.getUser', ['id' => 1]);
} catch (CommunicationException $e) {
    echo "RPC communication failed: " . $e->getMessage();
}
```

### ConnectFailedException

连接失败异常。

**命名空间**: `kuiper\rpc\exception`

**使用场景**：
- 无法建立 RPC 连接
- 服务端不可用

### TimedOutException

请求超时异常。

**命名空间**: `kuiper\rpc\exception`

**使用场景**：
- RPC 请求超过超时时间
- 服务端响应缓慢

### InvalidRequestException

无效请求异常。

**命名空间**: `kuiper\rpc\exception`

**子类**:
- InvalidMethodException
- InvalidParameterException

**使用场景**：
- 调用的方法不存在
- 参数格式错误

### BadResponseException

响应异常。

**命名空间**: `kuiper\rpc\exception`

**使用场景**：
- 响应格式错误
- 响应解析失败

### ServerException

RPC 服务端异常。

**命名空间**: `kuiper\rpc\exception`

**子类**:
- ServiceNotFoundException
- AuthenticationException

**使用场景**：
- 服务端处理请求时出错
- 服务不存在

### ServiceNotFoundException

服务未找到异常。

**命名空间**: `kuiper\rpc\exception`

**使用场景**：
- 服务发现失败
- 服务未注册

### RateLimitExceededException

RPC 限流异常。

**命名空间**: `kuiper\rpc\exception`

**使用场景**：
- RPC 调用频率超过限制

## 缓存模块异常

缓存模块主要使用 PSR-6 和 PSR-16 标准异常：

### InvalidArgumentException

无效参数异常。

**命名空间**: `Psr\Cache\InvalidArgumentException` 或 `Psr\SimpleCache\InvalidArgumentException`

**使用场景**：
- 缓存键名不合法
- TTL 值无效

**示例**:

```php
use Psr\SimpleCache\InvalidArgumentException;

try {
    $cache->set('', 'value');  // 空键名
} catch (InvalidArgumentException $e) {
    echo "Invalid cache key: " . $e->getMessage();
}
```

## 反射模块异常

### ReflectionException

反射异常基类。

**命名空间**: `kuiper\reflection\exception`

**子类**:
- ClassNotFoundException
- FileNotFoundException
- SyntaxErrorException
- InvalidTokenException
- TokenStoppedException

### ClassNotFoundException

类未找到异常。

**命名空间**: `kuiper\reflection\exception`

**使用场景**：
- 类加载失败
- 类不存在

### FileNotFoundException

文件未找到异常。

**命名空间**: `kuiper\reflection\exception`

**使用场景**：
- 读取的文件不存在
- 文件路径错误

### SyntaxErrorException

语法错误异常。

**命名空间**: `kuiper\reflection\exception`

**使用场景**：
- PHP 文件包含语法错误
- PHPDoc 解析失败

## Swoole 模块异常

### PoolException

连接池异常基类。

**命名空间**: `kuiper\swoole\exception`

**子类**:
- PoolInitializationException
- PoolTimeoutException
- PoolClosedException

### PoolTimeoutException

连接池超时异常。

**命名空间**: `kuiper\swoole\exception`

**使用场景**：
- 等待连接超时
- 连接池耗尽

**示例**:

```php
use kuiper\swoole\exception\PoolTimeoutException;

try {
    $connection = $pool->borrow();
} catch (PoolTimeoutException $e) {
    echo "Pool timeout: " . $e->getMessage();
}
```

### PoolClosedException

连接池已关闭异常。

**命名空间**: `kuiper\swoole\exception`

**使用场景**：
- 尝试从已关闭的连接池获取连接

### ConnectionException

连接异常。

**命名空间**: `kuiper\swoole\exception`

**使用场景**：
- Swoole 连接失败
- 连接中断

## 数据库模块异常

### DataAccessException

数据访问异常基类。

**命名空间**: `kuiper\db\exception`

**子类**:
- ConfigurationException
- DataIntegrityViolationException
- ExecutionFailException
- MetaModelException
- TransientDataAccessException
- NonTransientDataAccessException

### DataIntegrityViolationException

数据完整性违反异常。

**命名空间**: `kuiper\db\exception`

**使用场景**：
- 违反唯一约束
- 外键约束失败
- 数据类型不匹配

**示例**:

```php
use kuiper\db\exception\DataIntegrityViolationException;

try {
    $userRepository->save($user);
} catch (DataIntegrityViolationException $e) {
    echo "Data integrity violation: " . $e->getMessage();
}
```

### ExecutionFailException

执行失败异常。

**命名空间**: `kuiper\db\exception`

**使用场景**：
- SQL 执行失败
- 数据库错误

## 序列化异常

### SerializeException

序列化异常基类。

**命名空间**: `kuiper\serializer\exception`

**子类**:
- MalformedJsonException
- NotSerializableException
- TypeException
- UnexpectedValueException
- ClassNotFoundException

### MalformedJsonException

JSON 格式错误异常。

**命名空间**: `kuiper\serializer\exception`

**使用场景**：
- JSON 解析失败
- 格式不正确

### NotSerializableException

不可序列化异常。

**命名空间**: `kuiper\serializer\exception`

**使用场景**：
- 对象无法序列化
- 不支持的数据类型

### TypeException

类型异常。

**命名空间**: `kuiper\serializer\exception`

**使用场景**：
- 数据类型不匹配
- 转换失败

## JSON-RPC 异常

### JsonRpcServerException

JSON-RPC 服务端异常，携带标准错误码（-32601 方法不存在、-32602 参数非法、-32603 内部错误）。

**命名空间**: `kuiper\rpc\exception`

**使用场景**：
- 服务未找到 / 方法不存在
- 参数校验失败
- 业务方法执行失败

### JsonRpcErrorCode

JSON-RPC 标准错误码枚举。

**命名空间**: `kuiper\rpc`

## 异常处理最佳实践

### 全局异常处理

```php
#[Controller]
class ErrorController
{
    public function __construct(
        private LoggerInterface $logger
    ) {
    }

    #[ErrorHandler]
    public function handle(\Throwable $e): ResponseInterface
    {
        $this->logger->error('Unhandled exception', [
            'exception' => get_class($e),
            'message' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
        ]);

        if ($e instanceof ClientException) {
            return $this->jsonResponse([
                'error' => 'Service unavailable',
            ], 503);
        }

        return $this->jsonResponse([
            'error' => 'Internal server error',
        ], 500);
    }
}
```

### 自定义异常

```php
class UserNotFoundException extends \RuntimeException
{
    public function __construct(int $userId)
    {
        parent::__construct("User not found: {$userId}", 404);
    }
}

// 使用
throw new UserNotFoundException($userId);
```

### 异常重试

```php
use kuiper\rpc\exception\RetryableException;

class RetryableClientException extends ClientException implements RetryableException
{
    // 可重试的异常
}

// RPC 客户端会自动重试
```

## 相关文档

- [接口参考](/api/interfaces)
- [属性参考](/api/attributes)
- [Web 模块](/modules/web/)
- [RPC 模块](/modules/rpc/)
- [故障排查](/guide/troubleshooting)
