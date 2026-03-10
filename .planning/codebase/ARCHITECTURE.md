# 架构设计

**分析日期:** 2026-03-03

## 模式概览

**总体:** 模块化微服务框架，配备依赖注入容器

**核心特征:**
- 基于属性（Attribute）的配置和组件扫描
- 遵循 PSR 标准（HTTP、Cache、Logging）
- RPC 通信的灵活传输层
- Swoole 集成实现高性能异步操作
- 通过 DI 容器管理组件生命周期

## 分层架构

**核心框架层:**
- 用途: 所有应用功能的基础
- 位置: `src/`
- 包含: DI 容器、属性系统、配置管理
- 依赖: PHP-DI 容器、PSR 接口
- 被使用: 所有框架模块

**依赖注入层:**
- 用途: 管理组件生命周期和依赖关系
- 位置: `src/di/`
- 包含: ContainerBuilder、属性定义、组件扫描
- 依赖: PHP-DI、Reflection
- 被使用: 应用引导、配置类

**Web 层:**
- 用途: HTTP 请求处理和响应生成
- 位置: `src/web/`
- 包含: 控制器、中间件、路由、HTTP 处理
- 依赖: Slim 4、PSR-7、DI 容器
- 被使用: Web 应用、基于 HTTP 的服务

**RPC 层:**
- 用途: 远程过程调用通信
- 位置: `src/rpc/`
- 包含: 客户端/服务端实现、传输器、中间件
- 依赖: PSR 接口、传输实现
- 被使用: 微服务通信

**缓存层:**
- 用途: 数据缓存和性能优化
- 位置: `src/cache/`
- 包含: PSR-6/PSR-16 实现、多级缓存
- 依赖: 缓存驱动、DI 容器
- 被使用: 所有应用组件

**日志层:**
- 用途: 结构化日志和监控
- 位置: `src/logger/`
- 包含: 日志处理器、格式化器、处理器
- 依赖: Monolog、PSR-3
- 被使用: 所有框架组件

**反射层:**
- 用途: 类型解析和反射工具
- 位置: `src/reflection/`
- 包含: 类型解析器、DocBlock 处理器
- 依赖: PHP Reflection
- 被使用: DI 容器、序列化

**Swoole 集成:**
- 用途: 高性能异步操作
- 位置: `src/swoole/`
- 包含: 连接池、协程支持
- 依赖: Swoole 扩展
- 被使用: 性能关键组件

## 数据流

**应用引导流程:**

1. 从 `config.php` 和 `container.php` 加载容器配置
2. 组件扫描注册所有 `#[Component]` 类
3. 处理带有 `#[Configuration]` 的配置类
4. 从 `#[Bean]` 方法注册 Bean 定义
5. 构建容器并解析所有依赖

**请求处理流程 (Web):**

1. 接收 HTTP 请求
2. 路由匹配将路由映射到控制器方法
3. 控制器实例化并从容器注入依赖
4. 中间件链在控制器之前执行
5. 使用请求/响应调用控制器方法
6. 响应由中间件链处理
7. 发送 HTTP 响应给客户端

**RPC 通信流程:**

1. 客户端创建包含方法和参数的请求
2. 请求被序列化并通过传输器发送
3. 中间件链处理请求（重试、熔断器）
4. 服务端接收请求并路由到服务
5. 使用依赖执行服务方法
6. 响应被序列化并返回给客户端

**状态管理:**
- 容器管理单例组件实例
- 每个请求创建请求作用域组件
- 缓存层维护共享状态
- 会话状态由 Web 中间件处理

## 核心抽象

**依赖注入:**
- `ContainerInterface`: PSR-11 容器接口
- `DefinitionConfiguration`: 框架配置接口
- `Component`: 标记可注入类的属性

**Web 框架:**
- `ControllerInterface`: 控制器契约
- `AbstractController`: 支持请求/响应的基础控制器
- `@Controller`、`@GetMapping` 等: 路由定义

**RPC 框架:**
- `RpcClient`: 远程服务调用客户端
- `TransporterInterface`: 传输抽象
- `ServiceDiscoveryInterface`: 服务发现契约

**缓存:**
- `CacheItemPoolInterface`: PSR-6 缓存池
- `CacheInterface`: PSR-16 简单缓存
- `ChainCache`: 多级缓存实现

## 入口点

**控制台应用:**
- 位置: `demo/src/`
- 入口: Symfony Console 应用，使用 `#[AsCommand]`
- 组件: `FooCommand` 示例命令

**Web 应用:**
- 位置: `demo/src/`
- 入口: `IndexController`，带有 `#[Controller]` 和 `#[GetMapping]`
- 路由: `/` 端点
- 依赖: Logger、响应处理

**配置:**
- 位置: `demo/src/config.php` 和 `demo/src/container.php`
- 用途: 应用配置和容器设置
- 组件: 组件扫描、配置类

**测试套件:**
- 位置: `tests/`
- 结构: 按模块组织（di、web、rpc、cache 等）
- 入口: PHPUnit，使用自定义 TestCase 基类

## 错误处理

**策略:** 通过中间件进行集中式错误处理

**模式:**
- Web: 带有自定义异常处理器的错误处理中间件
- RPC: 重试和熔断器中间件
- 容器: 依赖解析的异常处理
- 验证: 系统边界的输入验证

## 横切关注点

**日志:**
- 基于 Monolog，带有自定义格式化器
- 使用 PSR-3 的结构化日志
- 控制器中的上下文感知日志

**验证:**
- 中间件级别的输入验证
- 支持基于模式的验证
- 使用清晰的错误消息快速失败

**认证:**
- `@PreAuthorize` 属性用于方法级安全
- `@LoginOnly` 中间件用于受保护端点
- 与外部认证提供者集成

---

*架构分析: 2026-03-03*
