# 架构设计

**分析日期:** 2026-03-27

## 模式概述

**总体架构:** Spring Boot 风格框架，基于 PHP 8 Attribute 注解驱动配置

**核心特性:**
- 依赖注入: 基于 PHP-DI，组件扫描 + Attribute 注解配置
- Web 框架: Slim 4，路由通过 Attribute 声明
- ORM 层: 基于 Attribute 的实体映射，类似 JPA 风格
- 序列化: 基于反射 + ObjectNormalizer，支持类型校验
- 事件驱动: Symfony EventDispatcher 封装
- 弹性模式: 重试 + 断路器模式
- Swoole 支持: 连接池、协程

## 层次结构

**核心层 (DI):**
- 定位: 整个框架的基础，所有其他模块都通过 DI 容器管理
- 位置: `src/di/`
- 包含: ContainerBuilder、ComponentScanner、ComponentCollection、属性注解
- 依赖: PHP-DI、laminas/laminas-code (代码生成)
- 被使用: 所有模块

**Web 层:**
- 定位: HTTP 请求处理，基于 Slim 4
- 位置: `src/web/`
- 包含: 控制器、路由、中间件、会话、视图、安全
- 依赖: Slim 4, Twig (可选)
- 入口: `WebConfiguration` 创建 App，`AttributeProcessor` 注册路由

**HTTP Client 层:**
- 定位: RPC 客户端，通过 Attribute 声明远程调用
- 位置: `src/http/client/`
- 包含: HttpClientFactory、HttpRpcRequestFactory、请求属性注解
- 依赖: Guzzle HTTP
- 使用: `#[HttpClient]` Attribute 标记接口，自动生成代理

**数据库层:**
- 定位: ORM 风格实体管理，CRUD Repository 模式
- 位置: `src/db/`
- 包含: 实体映射、元模型、QueryBuilder、事务管理、事件监听
- 依赖: PDO (各类驱动)
- 入口: `DbConfiguration`

**序列化层:**
- 定位: 对象与 JSON/数组互相转换
- 位置: `src/serializer/`
- 包含: Serializer、ClassMetadataFactory、Normalizer、TypeValidator
- 依赖: phpdocumentor/reflection-docblock、nikic/php-parser
- 入口: `Serializer`

**缓存层:**
- 定位: PSR-6/PSR-16 缓存接口实现
- 位置: `src/cache/`
- 包含: RedisCache、ArrayCache、SwooleTableCache、ChainedCache
- 入口: 各缓存工厂方法

**日志层:**
- 定位: 基于 Monolog 的日志系统
- 位置: `src/logger/`
- 入口: `LoggerConfiguration`

**事件层:**
- 定位: 事件分发，基于 Symfony EventDispatcher
- 位置: `src/event/`
- 入口: `EventDispatcher`

**弹性层:**
- 定位: 重试和断路器模式
- 位置: `src/resilience/`
- 包含: retry、circuitbreaker 子模块

**反射层:**
- 定位: PHP 类型解析、DocBlock 解析
- 位置: `src/reflection/`
- 依赖: nikic/php-parser

**Swoole 层:**
- 定位: Swoole 扩展集成
- 位置: `src/swoole/`
- 包含: 连接池、协程支持

## 数据流

**请求处理流:**
1. 入口: Slim App (`src/web/WebConfiguration.php`)
2. `AttributeProcessor` 扫描所有 `#[Controller]` 类，注册路由
3. 路由匹配到控制器方法，方法参数通过 DI 自动注入
4. 控制器返回数据，视图层渲染或直接 JSON 响应
5. 中间件在请求前后执行

**DI 容器构建流:**
1. `ContainerBuilder` 扫描组件 (`componentScan`)
2. `ComponentScanner` 遍历命名空间，收集带 `#[Component]` 的类
3. 加载 `#[Configuration]` 类，执行 `#[Bean]` 方法注册 Bean
4. 最终构建 PHP-DI Container

**数据库操作流:**
1. 实体类标记 `#[Entity]`，字段标记 `#[Column]`
2. `MetaModelFactory` 构建元模型
3. `AbstractCrudRepository` 提供 CRUD 方法
4. `Connection` / `ConnectionPool` 管理 PDO 连接
5. 事件 (`SqlExecutedEvent`, `BeforePersistEvent` 等) 贯穿执行过程

**序列化流:**
1. `Serializer.normalize()` -> `ObjectNormalizer` 遍历属性
2. `Serializer.denormalize()` -> 解析类型，递归构建对象
3. `ClassMetadataFactory` 读取 DocBlock 获取元数据
4. `CompilerTypeValidator` (编译期验证)

## 核心抽象

**Component 属性:**
- 用途: 标记类为 DI 组件，自动注册到容器
- 文件: `src/di/attribute/Component.php`
- 模式: `#[Component]` 直接使用，或被其他 Attribute 继承

**Configuration 属性:**
- 用途: 标记配置类，包含 `#[Bean]` 工厂方法
- 文件: `src/di/attribute/Configuration.php`
- 依赖: `#[Configuration(dependsOn: [...])]` 声明配置依赖顺序

**Bean 属性:**
- 用途: 标记配置类的方法为 Bean 工厂
- 文件: `src/di/attribute/Bean.php`
- 模式: `#[Bean]` 或 `#[Bean("name")]`

**Controller 属性:**
- 用途: 标记 Web 控制器类 (继承自 `#[Component]`)
- 文件: `src/web/attribute/Controller.php`
- 方法路由: `#[GetMapping]`, `#[PostMapping]` 等

**Entity/Table/Column 属性:**
- 用途: 标记数据库实体和字段映射
- 文件: `src/db/attribute/Entity.php`, `Table.php`, `Column.php`

**Repository 属性:**
- 用途: 标记 DAO 类
- 文件: `src/db/attribute/Repository.php`

**HttpClient 属性:**
- 用途: 标记 RPC 客户端接口
- 文件: `src/http/client/attribute/HttpClient.php`

## 入口点

**组件扫描入口:**
- 文件: `src/di/ContainerBuilder.php`
- 触发: `->componentScan(['App\\'])` 调用
- 职责: 扫描命名空间，注册组件，构建容器

**Web 应用入口:**
- 文件: `src/web/WebConfiguration.php`
- 触发: `#[Bean] slimApp()`
- 职责: 创建 Slim App，注册中间件、错误处理、视图

**路由注册入口:**
- 文件: `src/web/AttributeProcessor.php`
- 触发: `#[Bean] requestHandler()` -> `process()`
- 职责: 遍历 `#[Controller]`，注册路由和中间件

**HTTP Client 入口:**
- 文件: `src/http/client/HttpClientFactory.php`
- 触发: `#[HttpClient]` 接口注入
- 职责: 为标记接口生成动态代理

## 错误处理

**策略:** 分层处理
- Web 层: Slim ErrorMiddleware，错误渲染器 (JSON/HTML/Text)
- 数据库层: 异常层次 (DataAccessException -> NonTransientDataAccessException / TransientDataAccessException)
- 序列化层: SerializeException, TypeException, UnexpectedValueException
- 框架层: ConfigurationException

**路由处理:**
- `src/web/exception/` 包含业务异常 (RedirectException, UnauthorizedException)
- `src/web/handler/` 包含错误处理策略 (HttpRedirectHandler, UnauthorizedErrorHandler)

## 横切关注点

**日志:** Monolog，通过 `LoggerConfiguration` 配置，支持多 logger
**验证:** 输入验证在 Serializer、HTTP Client、DB 层都有体现
**安全:** ACL (`src/web/security/Acl.php`)、CSRF Token、LoginOnly 中间件
**缓存:** PSR-6/PSR-16 多实现，支持 Redis、SwooleTable、内存

---

*架构分析: 2026-03-27*
