# 属性参考

> 本文档列出 Kuiper 框架中可用的所有 PHP 8 Attribute（属性），用于声明式配置。

Kuiper 框架使用 PHP 8 Attribute（属性）进行声明式配置，避免使用 XML 或 YAML 配置文件。

## 目录

### [依赖注入属性](#依赖注入属性)

- [Service](#service)
- [Component](#component)
- [Configuration](#configuration)
- [Bean](#bean)
- [Inject](#inject)

### [Web 框架属性](#web-框架属性)

- [Controller](#controller)
- [路由属性](#路由属性)
  - [GetMapping](#getmapping)
  - [PostMapping](#postmapping)
  - [PutMapping](#putmapping)
  - [DeleteMapping](#deletemapping)
  - [PatchMapping](#patchmapping)
  - [OptionsMapping](#optionsmapping)
  - [RequestMapping](#requestmapping)
- [中间件属性](#中间件属性)
  - [CsrfToken](#csrftoken)
  - [PreAuthorize](#preauthorize)
  - [LoginOnly](#loginonly)
  - [RateLimit](#ratelimit)
  - [ErrorHandler](#errorhandler)

### [RPC 框架属性](#rpc-框架属性)

- [RpcService](#rpcservice)
- [RpcClient](#rpcclient)

## 依赖注入属性

### Service

标记类为业务服务，由容器自动扫描并注册。业务类推荐用它；
与 [Component](#component) 的依赖注入行为完全等价（`Service` 继承自 `Component`），
区别在语义与多出的 `description` 参数。

**命名空间**: `kuiper\di\attribute`

**用法**:

```php
```

**参数**:

| 参数 | 类型 | 必填 | 默认值 | 描述 |
|------|------|------|--------|------|
| value | string\|null | 否 | null | 组件名称，默认使用类名 |
| description | string\|null | 否 | null | 人读描述，目前不参与运行时逻辑 |

**示例**:

```php
use kuiper\di\attribute\Service;
#[Service(description: '用户与订单的业务编排')]
class UserService
{
    public function getUser(int $id): User
    {
        return User::find($id);
    }
}
```

### Component

标记类为组件，由容器自动扫描并注册。

**命名空间**: `kuiper\di\attribute`

**用法**:

```php
use kuiper\di\attribute\Service;

#[Service]
class UserService
{
    // ...
}
```

**参数**:

| 参数 | 类型 | 必填 | 默认值 | 描述 |
|------|------|------|--------|------|
| value | string\|null | 否 | null | 组件名称，默认使用类名 |

**示例**:

```php
use kuiper\di\attribute\Component;
#[Component]
class UserOrderCache
{
    // ...
}

#[Component('userOrderCache')]  // 指定名称
class UserOrderCache
{
    // ...
}
```

`#[Component]` 是语义中立的通用写法，适用于不属于"服务"语义的容器组件；
业务服务用 [Service](#service) 更清晰。

### Configuration

标记类为配置类，包含 Bean 定义方法。

**命名空间**: `kuiper\di\attribute`

**用法**:

```php

#[Configuration]
class AppConfiguration
{
    #[Bean]
    public function myService(): MyService
    {
        return new MyService();
    }
}
```

**参数**:

| 参数 | 类型 | 必填 | 默认值 | 描述 |
|------|------|------|--------|------|
| dependsOn | array | 否 | [] | 依赖的其他配置类 |

**示例**:

```php
#[Configuration(
    dependsOn: [DatabaseConfiguration::class]  // 依赖关系
)]
class AppConfiguration
{
    #[Bean]
    public function userService(Connection $connection): UserService
    {
        return new UserService($connection);
    }
}
```

### Bean

在配置类中定义 Bean。

**命名空间**: `kuiper\di\attribute`

**用法**:

```php

#[Configuration]
class DatabaseConfiguration
{
    #[Bean]
    public function connection(): Connection
    {
        return new Connection('localhost');
    }
}
```

**参数**:

| 参数 | 类型 | 必填 | 默认值 | 描述 |
|------|------|------|--------|------|
| name | string\|null | 否 | null | Bean 名称，默认使用方法名 |
| scope | string | 否 | singleton | 作用域：singleton、prototype |

**示例**:

```php
#[Configuration]
class CacheConfiguration
{
    #[Bean('redisCache')]  // 指定名称
    public function redisCache(): CacheInterface
    {
        return new RedisCache();
    }

    #[Bean(scope: 'prototype')]  // 原型作用域
    public function cacheItem(): CacheItem
    {
        return new CacheItem();
    }
}
```

### Inject

显式指定依赖注入，用于按名称注入或注入特定实现。

**命名空间**: `kuiper\di\attribute`

**用法**:

```php

class UserController
{
    public function __construct(
        #[Inject('userService')]
        private UserServiceInterface $userService
    ) {
    }
}
```

## Web 框架属性

### Controller

标记类为控制器，处理 HTTP 请求。

**命名空间**: `kuiper\web\attribute`

**用法**:

```php
use kuiper\web\attribute\Controller;

#[Controller]
class UserController
{
    #[GetMapping("/users")]
    public function list(): array
    {
        return ['users' => []];
    }
}
```

**参数**:

| 参数 | 类型 | 必填 | 默认值 | 描述 |
|------|------|------|--------|------|
| value | string\|null | 否 | null | 控制器基础路径 |

**示例**:

```php
#[Controller('/api/v1')]  // 基础路径
class UserController
{
    #[GetMapping("/users")]  // 完整路径：/api/v1/users
    public function list(): array
    {
        return ['users' => []];
    }
}
```

### 路由属性

#### GetMapping

定义 GET 请求路由。

**命名空间**: `kuiper\web\attribute`

**用法**:

```php
use kuiper\web\attribute\GetMapping;

#[GetMapping("/users/{id}")]
public function get(int $id): array
{
    return ['id' => $id];
}
```

**参数**:

| 参数 | 类型 | 必填 | 默认值 | 描述 |
|------|------|------|--------|------|
| mapping | string\|array | 是 | - | 路由路径 |
| name | string | 否 | '' | 路由名称 |

**示例**:

```php
#[GetMapping("/users/{id}", name: 'user_detail')]
public function get(int $id): array
{
    return ['id' => $id];
}

// 多路径
#[GetMapping(['/users', '/users/list'])]
public function list(): array
{
    return ['users' => []];
}
```

#### PostMapping

定义 POST 请求路由。

**命名空间**: `kuiper\web\attribute`

**用法**:

```php
use kuiper\web\attribute\PostMapping;

#[PostMapping("/users")]
public function create(RequestInterface $request): ResponseInterface
{
    $data = json_decode($request->getBody()->getContents(), true);
    // 创建用户
    return $this->jsonResponse(['success' => true]);
}
```

**参数**: 与 GetMapping 相同

#### PutMapping

定义 PUT 请求路由。

**命名空间**: `kuiper\web\attribute`

**用法**:

```php
use kuiper\web\attribute\PutMapping;

#[PutMapping("/users/{id}")]
public function update(int $id, RequestInterface $request): ResponseInterface
{
    $data = json_decode($request->getBody()->getContents(), true);
    // 更新用户
    return $this->jsonResponse(['success' => true]);
}
```

#### DeleteMapping

定义 DELETE 请求路由。

**命名空间**: `kuiper\web\attribute`

**用法**:

```php
use kuiper\web\attribute\DeleteMapping;

#[DeleteMapping("/users/{id}")]
public function delete(int $id): ResponseInterface
{
    // 删除用户
    return $this->jsonResponse(['success' => true]);
}
```

#### PatchMapping

定义 PATCH 请求路由。

**命名空间**: `kuiper\web\attribute`

**用法**:

```php
use kuiper\web\attribute\PatchMapping;

#[PatchMapping("/users/{id}")]
public function patch(int $id, RequestInterface $request): ResponseInterface
{
    // 部分更新用户
    return $this->jsonResponse(['success' => true]);
}
```

#### OptionsMapping

定义 OPTIONS 请求路由。

**命名空间**: `kuiper\web\attribute`

**用法**:

```php
use kuiper\web\attribute\OptionsMapping;

#[OptionsMapping("/users")]
public function options(): ResponseInterface
{
    return $this->responseFactory->createResponse()
        ->withHeader('Allow', 'GET, POST, PUT, DELETE');
}
```

#### RequestMapping

定义通用请求路由，支持多种 HTTP 方法。

**命名空间**: `kuiper\web\attribute`

**用法**:

```php
use kuiper\web\attribute\RequestMapping;

#[RequestMapping(
    path: "/users",
    method: ["GET", "POST"]
)]
public function handle(RequestInterface $request): ResponseInterface
{
    // 处理 GET 和 POST
}
```

**参数**:

| 参数 | 类型 | 必填 | 默认值 | 描述 |
|------|------|------|--------|------|
| path | string\|array | 是 | - | 路由路径 |
| method | array | 否 | [] | HTTP 方法：GET、POST、PUT、DELETE 等 |
| name | string | 否 | '' | 路由名称 |

### 中间件属性

#### CsrfToken

启用 CSRF 令牌验证。

**命名空间**: `kuiper\web\attribute`

**用法**:

```php
use kuiper\web\attribute\CsrfToken;

#[CsrfToken(repeatOk: true)]
#[PostMapping("/users")]
public function create(RequestInterface $request): ResponseInterface
{
    // ...
}
```

**参数**:

| 参数 | 类型 | 必填 | 默认值 | 描述 |
|------|------|------|--------|------|
| repeatOk | bool | 否 | true | 是否允许重复提交 |

**示例**:

```php
#[Controller]
class OrderController
{
    #[CsrfToken]
    #[PostMapping("/orders")]
    public function createOrder(RequestInterface $request): ResponseInterface
    {
        // 自动验证 CSRF 令牌
    }
}
```

#### PreAuthorize

访问控制，要求特定权限或角色。

**命名空间**: `kuiper\web\attribute`

**用法**:

```php
use kuiper\web\attribute\PreAuthorize;

#[PreAuthorize('hasRole("ADMIN")')]
#[PostMapping("/users")]
public function create(RequestInterface $request): ResponseInterface
{
    // 需要 ADMIN 角色
}
```

**参数**:

| 参数 | 类型 | 必填 | 默认值 | 描述 |
|------|------|------|--------|------|
| requiredAuthorities | array | 是 | - | 必需的权限（全部满足） |
| anyAuthorities | array | 否 | [] | 可选的权限（满足其一） |

**示例**:

```php
#[PreAuthorize('hasRole("ADMIN")')]
#[GetMapping("/admin")]
public function admin(): ResponseInterface
{
    // 需要 ADMIN 角色
}

#[PreAuthorize(
    requiredAuthorities: ['hasRole("USER")'],
    anyAuthorities: ['hasPermission("EDIT")', 'hasPermission("DELETE")']
)]
#[PutMapping("/users/{id}")]
public function update(int $id): ResponseInterface
{
    // 需要 USER 角色，且具备 EDIT 或 DELETE 权限
}
```

#### LoginOnly

要求用户登录。

**命名空间**: `kuiper\web\attribute`

**用法**:

```php
use kuiper\web\attribute\LoginOnly;

#[LoginOnly]
#[GetMapping("/profile")]
public function profile(): ResponseInterface
{
    // 需要登录
}
```

#### RateLimit

限流控制，防止接口被过度调用。

**命名空间**: `kuiper\web\attribute`

**用法**:

```php
use kuiper\web\attribute\RateLimit;

#[RateLimit(limit: 100, window: 60)]
#[GetMapping("/api/data")]
public function getData(): ResponseInterface
{
    // 每分钟最多 100 次请求
}
```

**参数**:

| 参数 | 类型 | 必填 | 默认值 | 描述 |
|------|------|------|--------|------|
| limit | int | 否 | 100 | 请求上限 |
| window | int | 否 | 60 | 时间窗口（秒） |
| strategy | string | 否 | 'ip' | 限流策略：ip、user、header |
| includeMethod | bool | 否 | false | 是否区分请求方法 |

**示例**:

```php
#[RateLimit(limit: 10, window: 60)]
#[PostMapping("/api/sms")]
public function sendSms(RequestInterface $request): ResponseInterface
{
    // 每分钟最多 10 次短信发送
}
```

#### ErrorHandler

自定义错误处理器。

**命名空间**: `kuiper\web\attribute`

**用法**:

```php
use kuiper\web\attribute\ErrorHandler;

#[Controller]
class ErrorController
{
    #[ErrorHandler]
    public function handle(\Throwable $e): ResponseInterface
    {
        return $this->jsonResponse([
            'error' => $e->getMessage(),
        ], 500);
    }
}
```

## RPC 框架属性

### RpcService

标记接口或类为 JSON-RPC 服务，实现类由容器绑定。

**命名空间**: `kuiper\rpc\attribute`

**用法**:

```php
use kuiper\rpc\attribute\RpcService;

#[RpcService(service: 'UserService', ns: 'demo', version: '1.0')]
interface UserService
{
    public function getUser(int $id): array;
}
```

### RpcClient

创建 JSON-RPC 客户端代理。

**命名空间**: `kuiper\rpc\attribute`

**用法**:

```php
use kuiper\rpc\attribute\RpcClient;

#[RpcClient(service: 'UserService', ns: 'demo')]
interface UserServiceInterface
{
    public function get(int $id): array;
}
```

> `#[RpcClient]` 只能标在**接口/类**上（`TARGET_CLASS`），不能标在方法上。
> 标了之后，`RpcClientConfiguration` 会为它生成代理定义，注入时按接口类型拿到代理对象。

## 使用示例

### 完整的控制器示例

```php
use kuiper\web\attribute\Controller;
use kuiper\web\attribute\GetMapping;
use kuiper\web\attribute\PostMapping;
use kuiper\web\attribute\LoginOnly;
use kuiper\web\attribute\RateLimit;

#[Controller]
class UserController
{
    #[GetMapping("/users/{id}")]
    public function get(int $id): array
    {
        return ['id' => $id];
    }

    #[LoginOnly]
    #[RateLimit(limit: 10, window: 60)]
    #[PostMapping("/users")]
    public function create(RequestInterface $request): array
    {
        return ['success' => true];
    }
}
```

### 完整的配置类示例

```php

#[Configuration]
class AppConfiguration
{
    #[Bean]
    public function userService(): UserService
    {
        return new UserService();
    }

    #[Bean('cache')]
    public function cache(): CacheInterface
    {
        return new RedisCache();
    }
}
```

## 相关文档

- [依赖注入模块](/modules/di/)
- [Web 框架模块](/modules/web/)
- [RPC 框架模块](/modules/rpc/)
- [接口参考](/api/interfaces)
