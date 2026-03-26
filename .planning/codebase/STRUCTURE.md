# 代码结构

**分析日期:** 2026-03-27

## 目录布局

```
kuiper-v9/
├── src/                          # 框架核心源码
├── tests/                        # 单元测试和集成测试
├── demo/                         # 示例应用
├── docs/                         # 文档
├── scripts/                      # 构建脚本
├── .planning/codebase/            # 本文档所在位置
├── composer.json
└── phpunit.xml.dist
```

## 源码目录结构 (src/)

```
src/
├── cache/           # 缓存系统 (PSR-6/PSR-16)
├── console/         # 控制台命令
├── db/              # 数据库 ORM 层
├── di/              # 依赖注入核心
├── event/           # 事件分发
├── helper/          # 工具类和辅助函数
├── http/            # HTTP 客户端 (RPC)
├── logger/          # 日志系统
├── reflection/      # 反射和类型解析
├── resilience/      # 弹性模式 (重试、断路器)
├── runtime/         # 运行时集成
├── serializer/      # 序列化器
├── swoole/          # Swoole 集成
└── web/             # Web 框架
```

## 目录用途详解

**`src/di/` - 依赖注入核心:**
- 核心文件: `ContainerBuilder.php`, `Container.php`, `ComponentScanner.php`
- 属性: `src/di/attribute/Component.php`, `Bean.php`, `Configuration.php`, `Service.php`
- 定义加载: `ComponentDefinitionSource.php`, `ConfigDefinitionSource.php`, `ConfigurationDefinitionLoader.php`
- 集合: `ComponentCollection.php` (存储所有已扫描组件)

**`src/web/` - Web 框架:**
- 属性: `src/web/attribute/` - Controller, GetMapping, PostMapping 等
- 控制器: `src/web/controller/` - AbstractController, ControllerTrait
- 中间件: `src/web/middleware/` - Session, CsrfToken, PreAuthorize, RateLimit 等
- 视图: `src/web/view/` - PhpView, TwigView
- 安全: `src/web/security/` - Acl, Auth, CsrfToken, UserIdentity
- 会话: `src/web/session/` - PhpSession, CacheStoreSession 等
- 限流: `src/web/ratelimit/` - SlidingWindowRateLimiter, Storage
- 处理器: `src/web/handler/` - ErrorHandler, HttpRedirectHandler
- 配置: `WebConfiguration.php` - 核心配置类

**`src/db/` - 数据库层:**
- 核心: `AbstractCrudRepository.php`, `Criteria.php`, `Connection.php`
- 连接池: `ConnectionPool.php`, `SingleConnectionPool.php`, `PooledTransactionManager.php`
- 属性: `src/db/attribute/` - Entity, Table, Column, Id, Repository 等
- 转换器: `src/db/converter/` - PrimitiveConverter, EnumConverter, DateTimeConverter 等
- 元模型: `src/db/metadata/` - MetaModel, MetaModelFactory
- 事件: `src/db/event/` - SqlExecutedEvent, BeforePersistEvent 等
- 异常: `src/db/exception/` - DataAccessException 及子类
- 查询: `src/db/criteria/` - ExpressionClause, AndClause, OrClause 等

**`src/serializer/` - 序列化:**
- 核心: `Serializer.php`, `SerializerInterface.php`
- 元数据: `ClassMetadataFactory.php`, `ClassMetadata.php`
- 标准化器: `src/serializer/normalizer/ObjectNormalizer.php`
- 适配器: `src/serializer/adapter/` - Valinor 适配器
- 编译器: `src/serializer/compiler/CompiledTypeValidator.php`

**`src/http/client/` - HTTP 客户端:**
- 工厂: `HttpClientFactory.php`, `HttpClientConfiguration.php`
- 请求: `src/http/client/request/Request.php`, `File.php`
- 属性: `src/http/client/attribute/HttpClient.php`, `GetMapping.php`, `PostMapping.php` 等

**`src/cache/` - 缓存:**
- 实现: `ArrayCache.php`, `RedisCache.php`, `SwooleTableCache.php`, `ChainedCache.php`
- PSR-6 实现: `src/cache/stash/CacheItemPool.php`, `src/cache/stash/driver/`

**`src/resilience/` - 弹性模式:**
- 重试: `src/resilience/retry/` - RetryPolicy, BackoffPolicy
- 断路器: `src/resilience/circuitbreaker/` - CircuitBreaker, CircuitBreakerState
- 核心: `src/resilience/core/` - ServiceLevelControl

**`src/reflection/` - 反射:**
- 类型: `ReflectionType.php`, `ReflectionTypeInterface.php`
- 解析: `PhpstanTypeParser.php`, `ReflectionDocBlockFactory.php`
- 命名空间: `ReflectionNamespace.php` (组件扫描用)
- 分析: `src/reflection/analysis/ClassNodeVisitor.php`

**`src/swoole/` - Swoole 集成:**
- 连接池: `src/swoole/pool/DefaultConnectionPool.php`, `ConnectionProxyGenerator.php`
- 协程: `src/swoole/coroutine/`

**`src/event/` - 事件:**
- `EventDispatcher.php` - 基于 Symfony EventDispatcher

**`src/logger/` - 日志:**
- `LoggerFactory.php`, `LoggerConfiguration.php`
- `src/logger/processor/`

**`src/helper/` - 工具:**
- `Config.php` - 点号分隔配置访问
- `Arrays.php`, `Text.php`, `EnumHelper.php`
- `functions.php` - 辅助函数文件
- `ComposerJson.php` - composer.json 解析

## 关键文件位置

**入口配置:**
- `src/di/ContainerBuilder.php` - 容器构建器
- `src/web/WebConfiguration.php` - Web 配置 (依赖 HttpMessageFactoryConfiguration)
- `src/db/DbConfiguration.php` - 数据库配置
- `src/logger/LoggerConfiguration.php` - 日志配置

**核心应用文件 (项目级，通常在应用中使用):**
- `Application::create()` - 应用入口
- 配置文件: `config.php`, `container.php`

## 命名约定

**文件:**
- 类文件: 帕斯卡命名，如 `ContainerBuilder.php`, `WebConfiguration.php`
- Trait 文件: 帕斯卡命名 + Trait 后缀，如 `ConfigAwareTrait.php`
- 接口文件: 帕斯卡命名，如 `SerializerInterface.php`
- 异常文件: Exception 后缀，如 `DataAccessException.php`

**类名:**
- 普通类: 帕斯卡命名，如 `ComponentScanner`
- 异常: `XxxException`
- 接口: `XxxInterface`
- Trait: `XxxTrait`
- 属性 (Attribute): 无后缀，如 `Component`, `Bean`, `Entity`
- 配置类: `XxxConfiguration`

**方法:**
- 驼峰命名，如 `build()`, `addDefinitions()`, `componentScan()`

**目录:**
- 全小写，下划线分隔，如 `ratelimit`, `stash`, `converter`

## 新增代码放置位置

**新增 DI 组件属性:**
- 文件: `src/di/attribute/Xxx.php`
- 模式: `#[\Attribute]` 注解，`#[Attribute::TARGET_CLASS|TARGET_METHOD]`

**新增 Web 属性:**
- 文件: `src/web/attribute/XxxMapping.php`
- 模式: 继承或实现 `RequestMappingInterface`

**新增数据库属性:**
- 文件: `src/db/attribute/Xxx.php`
- 模式: `#[\Attribute(\Attribute::TARGET_CLASS|\Attribute::TARGET_PROPERTY)]`

**新增中间件:**
- 文件: `src/web/middleware/Xxx.php`
- 实现: `MiddlewareFactory` Attribute 或 PSR-15 Middleware

**新增数据库转换器:**
- 文件: `src/db/converter/XxxConverter.php`
- 实现: `AttributeConverterInterface`

**新增序列化标准化器:**
- 文件: `src/serializer/normalizer/XxxNormalizer.php`
- 实现: `NormalizerInterface`

**新增 Resilience 策略:**
- 重试: `src/resilience/retry/XxxRetryPolicy.php`
- 断路器: `src/resilience/circuitbreaker/XxxState.php`

**新增测试:**
- 单元测试: `tests/XxxTest.php`
- 集成测试: `tests/integration/XxxTest.php`
- 遵循 PHPUnit 约定

## 特殊目录

**`src/helper/functions.php`:**
- 用途: 全局辅助函数 (如 `kuiper\helper\env()`)
- 加载: `composer.json` 的 `files` autoload

**`src/cache/stash/`:**
- 用途: PSR-6 缓存规范的自包含实现
- 内部驱动: `src/cache/stash/driver/Ephemeral.php` 等

**`src/db/criteria/`:**
- 用途: 查询构造器 DSL (ExpressionClause, AndClause, OrClause 等)

**`src/serializer/adapter/valinor/`:**
- 用途: Valinor 库集成适配器

**`src/http/client/attribute/`:**
- 用途: HTTP 客户端方法注解 (`#[GetMapping]`, `#[PostMapping]` 等)

---

*结构分析: 2026-03-27*
