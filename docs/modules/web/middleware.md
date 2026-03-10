# 中间件

中间件是在请求到达控制器之前或响应返回客户端之前执行的过滤器。Kuiper Web 模块提供灵活的中间件系统，支持全局和路由级别的中间件。

## 中间件概念

### 什么是中间件

中间件是一个拦截 HTTP 请求和响应的组件，可以：

- **请求前处理**: 验证、认证、日志记录等
- **请求后处理**: 修改响应、添加头部等
- **中断请求**: 权限不足时返回错误响应

### 中间件执行顺序

```
请求 → 中间件1 → 中间件2 → ... → 控制器
                                    ↓
响应 ← 中间件1 ← 中间件2 ← ... ← 控制器
```

::: tip 洋葱模型
中间件采用洋葱模型：请求时从外向内进入，响应时从内向外返回。
:::

## 内置中间件

### CsrfToken 中间件

CSRF（跨站请求伪造）保护中间件：

```php
<?php
declare(strict_types=1);

namespace App\controller;

use kuiper\web\attribute\_controller;
use kuiper\web\attribute\PostMapping;
use kuiper\web\middleware\CsrfToken;

#[Controller]
class FormController
{
    #[PostMapping("/submit")]
    #[CsrfToken]  // 启用 CSRF 保护
    public function submit(): array
    {
        return ['submitted' => true];
    }
}
```

::: warning CSRF 保护重要性
- CSRF 攻击可以伪装用户身份执行未授权操作
- 所有修改数据的操作都应该启用 CSRF 保护
- 使用 GET 方法的请求不需要 CSRF 保护
:::

#### 配置选项

```php
<?php
use kuiper\web\middleware\CsrfToken;

#[CsrfToken(repeatOk: false)]  // 默认：token 不能重复使用
public function submit(): array
{
    return ['submitted' => true];
}

#[CsrfToken(repeatOk: true)]  // 允许 token 重复使用（不推荐）
public function multiStep(): array
{
    return ['step' => 'completed'];
}
```

::: danger 安全警告
设置 `repeatOk: true` 会降低安全性，仅在特殊业务需求（如多步骤向导）时使用。
:::

### LoginOnly 中间件

限制只有登录用户才能访问：

```php
<?php
use kuiper\web\attribute\LoginOnly;

#[Controller]
class ProfileController
{
    #[GetMapping("/profile")]
    #[LoginOnly]  // 需要登录
    public function profile(): array
    {
        return ['user' => 'current_user'];
    }

    #[GetMapping("/settings")]
    #[LoginOnly]  // 需要登录
    public function settings(): array
    {
        return ['settings' => []];
    }
}
```

### PreAuthorize 中间件

基于权限的访问控制：

```php
<?php
use kuiper\web\attribute\PreAuthorize;

#[Controller]
class AdminController
{
    #[GetMapping("/admin/users")]
    #[PreAuthorize(requiredAuthorities: ['ADMIN'])]
    public function listUsers(): array
    {
        return ['users' => []];
    }

    #[PostMapping("/admin/users")]
    #[PreAuthorize(requiredAuthorities: ['ADMIN', 'USER_MANAGER'])]
    public function createUser(): array
    {
        return ['created' => true];
    }

    #[DeleteMapping("/admin/users/{id}")]
    #[PreAuthorize(anyAuthorities: ['ADMIN', 'SUPER_ADMIN'])]
    public function deleteUser(int $id): array
    {
        return ['deleted' => true];
    }
}
```

::: tip 权限参数
- `requiredAuthorities`: 需要拥有所有指定权限（AND）
- `anyAuthorities`: 需要拥有任意一个权限（OR）
:::

### RateLimit 中间件

速率限制中间件，防止 API 被滥用：

```php
<?php
use kuiper\web\attribute\RateLimit;

#[Controller]
class ApiController
{
    #[GetMapping("/api/data")]
    #[RateLimit(limit: 100, window: 60)]  // 每分钟最多 100 次请求
    public function getData(): array
    {
        return ['data' => []];
    }

    #[PostMapping("/api/submit")]
    #[RateLimit(limit: 10, window: 60)]  // 每分钟最多 10 次请求
    public function submit(): array
    {
        return ['submitted' => true];
    }
}
```

::: details 速率限制响应头
速率限制中间件会在响应中添加以下头部：
- `X-RateLimit-Limit`: 请求限制数量
- `X-RateLimit-Remaining`: 剩余请求数
- `X-RateLimit-Reset`: 限制重置时间
:::

### ErrorHandler 中间件

异常处理中间件，捕获和处理异常：

```php
<?php
use kuiper\web\attribute\ErrorHandler;
use App\exception\ValidationException;

#[Controller]
#[ErrorHandler(ValidationException::class)]
class FormController
{
    public function handleValidation(\Exception $e): array
    {
        return [
            'error' => 'Validation failed',
            'messages' => $e->getErrors(),
        ], 422;
    }

    #[PostMapping("/submit")]
    public function submit(): array
    {
        // 如果抛出 ValidationException，会被 handleValidation 捕获
        throw new ValidationException(['name' => 'required']);
    }
}
```

## 中间件属性使用

### 方法级别中间件

在控制器方法上应用中间件：

```php
<?php
#[Controller]
class SecureController
{
    #[GetMapping("/secure")]
    #[LoginOnly]
    #[PreAuthorize(requiredAuthorities: ['USER'])]
    #[RateLimit(limit: 60, window: 60)]
    public function secureAction(): array
    {
        return ['data' => 'secure'];
    }
}
```

### 类级别中间件

在控制器类上应用中间件，影响所有方法：

```php
<?php
use kuiper\web\attribute\Controller;
use kuiper\web\attribute\LoginOnly;
use kuiper\di\attribute\Component;

#[Controller]
#[LoginOnly]  // 所有方法都需要登录
#[Component]
class AdminPanelController
{
    #[GetMapping("/admin")]
    public function index(): array
    {
        return ['admin' => 'panel'];
    }

    #[GetMapping("/admin/users")]
    public function users(): array
    {
        return ['users' => []];
    }

    // 所有方法都会先经过 LoginOnly 中间件
}
```

### 中间件优先级

中间件按照优先级顺序执行：

```php
<?php
use kuiper\web\attribute\GetMapping;
use kuiper\web\middleware\CsrfToken;
use kuiper\web\middleware\RateLimit;

#[Controller]
class PriorityController
{
    #[GetMapping("/action")]
    #[CsrfToken(priority: 100)]  // 先执行
    #[RateLimit(limit: 10, window: 60, priority: 200)]  // 后执行
    public function action(): array
    {
        return ['done' => true];
    }
}
```

::: tip 优先级规则
- 优先级数字越小，执行越早
- 默认优先级为 0
- 相同优先级时按添加顺序执行
:::

## 自定义中间件

### 创建中间件类

实现 `MiddlewareInterface` 接口：

```php
<?php
declare(strict_types=1);

namespace App\middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class LoggingMiddleware implements MiddlewareInterface
{
    public function __construct(
        private LoggerInterface $logger
    ) {}

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        $startTime = microtime(true);

        // 记录请求
        $this->logger->info('Incoming request', [
            'method' => $request->getMethod(),
            'uri' => (string) $request->getUri(),
        ]);

        // 继续处理请求
        $response = $handler->handle($request);

        // 记录响应
        $duration = microtime(true) - $startTime;
        $this->logger->info('Request completed', [
            'status' => $response->getStatusCode(),
            'duration' => round($duration * 1000, 2) . 'ms',
        ]);

        return $response;
    }
}
```

### 创建中间件属性

创建属性类以支持 `#[Middleware]` 语法：

```php
<?php
declare(strict_types=1);

namespace App\attribute;

use kuiper\web\middleware\AbstractMiddlewareFactory;
use App\middleware\LoggingMiddleware;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD)]
class LogRequest extends AbstractMiddlewareFactory
{
    public function __construct(
        private readonly int $priority = 0
    ) {}

    public function getPriority(): int
    {
        return $this->priority;
    }

    public function create(\Psr\Container\ContainerInterface $container): MiddlewareInterface
    {
        return new LoggingMiddleware(
            $container->get(LoggerInterface::class)
        );
    }
}
```

### 使用自定义中间件

```php
<?php
use App\attribute\LogRequest;

#[Controller]
class TrackedController
{
    #[GetMapping("/track")]
    #[LogRequest(priority: 10)]
    public function track(): array
    {
        return ['tracked' => true];
    }
}
```

### 注册全局中间件

在配置中注册全局中间件：

```php
<?php
// src/container.php
return [
    'configuration' => [
        \kuiper\web\WebConfiguration::class,
        App\attributes\MiddlewareConfiguration::class,
    ],
];

// src/attributes/MiddlewareConfiguration.php
#[Configuration]
class MiddlewareConfiguration
{
    #[Bean]
    public function webConfiguration(): array
    {
        return [
            'web' => [
                'middleware' => [
                    'global' => [
                        App\middleware\LoggingMiddleware::class,
                        App\middleware\CorsMiddleware::class,
                    ],
                ],
            ],
        ];
    }
}
```

## 中间件模式

### 认证中间件

```php
<?php
class AuthenticationMiddleware implements MiddlewareInterface
{
    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        $token = $request->getHeaderLine('Authorization');

        if (!$this->isValidToken($token)) {
            return new JsonResponse(
                ['error' => 'Unauthorized'],
                401
            );
        }

        // 将用户信息添加到请求中
        $user = $this->getUserFromToken($token);
        $request = $request->withAttribute('user', $user);

        return $handler->handle($request);
    }

    private function isValidToken(string $token): bool
    {
        return str_starts_with($token, 'Bearer ');
    }

    private function getUserFromToken(string $token): array
    {
        // 解析 token 获取用户信息
        return ['id' => 1, 'name' => 'User'];
    }
}
```

### CORS 中间件

```php
<?php
class CorsMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly array $allowedOrigins = ['*']
    ) {}

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        // 处理预检请求
        if ($request->getMethod() === 'OPTIONS') {
            return $this->handlePreflightRequest($request);
        }

        $response = $handler->handle($request);

        // 添加 CORS 头部
        return $this->addCorsHeaders($response, $request);
    }

    private function handlePreflightRequest(ServerRequestInterface $request): ResponseInterface
    {
        $response = new Response(200);

        return $this->addCorsHeaders($response, $request);
    }

    private function addCorsHeaders(
        ResponseInterface $response,
        ServerRequestInterface $request
    ): ResponseInterface {
        $origin = $request->getHeaderLine('Origin');

        if (in_array('*', $this->allowedOrigins) || in_array($origin, $this->allowedOrigins)) {
            $response = $response->withHeader('Access-Control-Allow-Origin', $origin);
        }

        return $response
            ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
            ->withHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization')
            ->withHeader('Access-Control-Max-Age', '86400');
    }
}
```

### 响应压缩中间件

```php
<?php
class CompressionMiddleware implements MiddlewareInterface
{
    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        $response = $handler->handle($request);

        // 检查客户端是否支持压缩
        $acceptEncoding = $request->getHeaderLine('Accept-Encoding');

        if (!str_contains($acceptEncoding, 'gzip')) {
            return $response;
        }

        // 检查响应是否应该压缩
        $contentType = $response->getHeaderLine('Content-Type');

        if (!str_starts_with($contentType, 'application/json')
            && !str_starts_with($contentType, 'text/')) {
            return $response;
        }

        // 压缩响应体
        $body = $response->getBody();
        $body->rewind();
        $content = $body->getContents();
        $compressed = gzencode($content, 6);

        return $response
            ->withBody(new Stream(fopen('php://memory', 'rw')))
            ->withHeader('Content-Encoding', 'gzip')
            ->withHeader('Content-Length', (string) strlen($compressed));
    }
}
```

## 中间件最佳实践

### 1. 保持中间件单一职责

```php
<?php
// ✅ 好的做法
class AuthenticationMiddleware { /* 只处理认证 */ }
class LoggingMiddleware { /* 只处理日志 */ }
class RateLimitMiddleware { /* 只处理限流 */ }

// ❌ 不好的做法
class EverythingMiddleware
{
    // 同时处理认证、日志、限流等
}
```

### 2. 中间件应该快速执行

```php
<?php
// ✅ 好的做法：快速检查
class AuthMiddleware
{
    public function process($request, $handler)
    {
        if (!$this->hasValidToken($request)) {
            return new JsonResponse(['error' => 'Unauthorized'], 401);
        }
        return $handler->handle($request);
    }
}

// ❌ 不好的做法：耗时操作
class AuthMiddleware
{
    public function process($request, $handler)
    {
        // 数据库查询、网络请求等耗时操作
        $user = $this->userRepository->findByToken(...); // 慢
        return $handler->handle($request);
    }
}
```

### 3. 正确处理请求和响应

```php
<?php
class CustomMiddleware implements MiddlewareInterface
{
    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        // 1. 请求前处理
        $request = $this->modifyRequest($request);

        // 2. 调用处理器
        $response = $handler->handle($request);

        // 3. 响应后处理
        $response = $this->modifyResponse($response);

        // 4. 返回响应
        return $response;
    }
}
```

### 4. 中间件可组合和重用

```php
<?php
#[Controller]
class ApiController
{
    #[GetMapping("/api/resource")]
    #[ApiAuth]           // 自定义认证中间件
    #[RateLimit(100, 60)]  // 速率限制
    #[LogApiCall]         // API 日志
    public function getResource(): array
    {
        return ['resource' => 'data'];
    }
}
```

## 故障排查

### 中间件未执行

**问题**: 中间件没有生效

**解决方案**:
```bash
# 检查中间件是否正确实现 MiddlewareInterface
# 检查中间件属性是否正确应用到方法或类
# 检查中间件优先级是否正确
```

### 中间件执行顺序错误

**问题**: 中间件按错误的顺序执行

**解决方案**:
```php
// 明确设置中间件优先级
#[CsrfToken(priority: 100)]
#[RateLimit(limit: 10, window: 60, priority: 200)]
public function action(): array
{
    return [];
}
```

### 响应被修改

**问题**: 中间件意外修改了响应

**解决方案**:
```php
// 在中间件中检查响应状态
if ($response->getStatusCode() >= 400) {
    // 不修改错误响应
    return $response;
}
```

## 下一步

- [ ] 学习[请求响应](request-response.md)以深入理解 HTTP 消息
- [ ] 查看[错误处理](error-handling.md)以处理异常情况
- [ ] 了解[视图集成](views.md)以渲染模板
