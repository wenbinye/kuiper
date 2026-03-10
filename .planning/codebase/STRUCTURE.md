# 代码结构

**分析日期:** 2026-03-03

## 目录布局

```
kuiper-v9/
├── demo/                          # 示例应用
│   ├── src/                      # 示例源代码
│   │   ├── config.php             # 应用配置
│   │   ├── container.php          # 容器配置
│   │   ├── FooCommand.php         # 控制台命令示例
│   │   └── IndexController.php    # Web 控制器示例
│   ├── public/                   # Web 根目录
│   ├── logs/                     # 应用日志
│   ├── bin/                      # 二进制文件
│   └── .vscode/                  # VSCode 配置
├── src/                          # 框架源代码
│   ├── Application.php           # 应用入口（已移动？）
│   ├── di/                       # 依赖注入
│   ├── web/                      # Web 框架
│   ├── rpc/                      # RPC 框架
│   ├── cache/                    # 缓存系统
│   ├── logger/                   # 日志系统
│   ├── reflection/               # 反射工具
│   ├── swoole/                  # Swoole 集成
│   ├── serializer/               # 序列化
│   ├── console/                  # 控制台应用
│   ├── db/                      # 数据库工具
│   ├── event/                   # 事件系统
│   ├── helper/                  # 辅助工具
│   ├── http/                    # HTTP 客户端
│   ├── jsonrpc/                 # JSON-RPC
│   ├── resilience/              # 弹性模式
│   └── runtime/                 # 运行时支持
├── tests/                       # 测试套件
│   ├── di/                     # DI 模块测试
│   ├── web/                     # Web 模块测试
│   ├── rpc/                     # RPC 模块测试
│   ├── cache/                   # 缓存测试
│   ├── logger/                  # Logger 测试
│   ├── reflection/              # 反射测试
│   ├── swoole/                 # Swoole 测试
│   ├── serializer/              # 序列化器测试
│   └── helper/                  # Helper 测试
└── .claude/                     # Claude Code 配置
    └── settings.local.json       # 本地设置
```

## 目录用途

**src/di/**:
- 用途: 依赖注入容器管理
- 包含: 容器构建器、组件扫描器、属性定义
- 关键文件: `ContainerBuilder.php`、`ComponentDefinitionSource.php`
- 类型: 配置类、容器工具

**src/web/**:
- 用途: 基于 Slim 4 的 HTTP Web 框架
- 包含: 控制器、中间件、路由、HTTP 处理
- 关键文件: `WebConfiguration.php`、`AbstractController.php`
- 类型: 控制器、中间件、处理器、异常

**src/rpc/**:
- 用途: RPC 通信框架
- 包含: 客户端/服务端实现、传输器
- 关键文件: `RpcClient.php`、`TransporterInterface.php`
- 类型: 客户端、服务端、传输器、中间件

**src/cache/**:
- 用途: 多级缓存系统
- 包含: PSR-6/PSR-16 实现
- 关键文件: `CacheConfiguration.php`、`ChainCache.php`
- 类型: 缓存池、驱动器、存储

**src/logger/**:
- 用途: 结构化日志系统
- 包含: 日志处理器、格式化器
- 关键文件: `LoggerConfiguration.php`、`LogFormatterInterface.php`
- 类型: 处理器、格式化器、处理器

**src/reflection/**:
- 用途: 类型解析和反射工具
- 包含: 类型解析器、DocBlock 处理器
- 关键文件: `ReflectionType.php`、`ReflectionDocBlockFactory.php`
- 类型: 解析器、解析器、分析器

**src/swoole/**:
- 用途: Swoole 集成实现高性能
- 包含: 连接池、协程支持
- 关键文件: `ConnectionPool.php`、`Coroutine.php`
- 类型: 池、协程、代理

**demo/src/**:
- 用途: 展示框架功能的示例应用
- 包含: 示例控制器、命令、配置
- 关键文件: `IndexController.php`、`FooCommand.php`
- 类型: 控制器、命令、配置

**tests/**:
- 用途: 综合测试套件
- 包含: 单元、集成和基准测试
- 结构: 按模块组织，包含 fixtures
- 类型: 测试类、fixtures、基准测试

## 关键文件位置

**入口点:**
- `demo/src/config.php`: 应用配置
- `demo/src/container.php`: 容器设置
- `demo/src/IndexController.php`: Web 控制器示例
- `demo/src/FooCommand.php`: 控制台命令示例

**配置:**
- `src/di/ContainerBuilder.php`: DI 容器构建逻辑
- `src/web/WebConfiguration.php`: Web 模块配置
- `src/cache/CacheConfiguration.php`: 缓存配置
- `src/logger/LoggerConfiguration.php`: Logger 配置

**核心逻辑:**
- `src/di/ContainerBuilder.php`: 依赖注入核心
- `src/web/controller/AbstractController.php`: Web 控制器基类
- `src/rpc/client/RpcClient.php`: RPC 客户端实现
- `src/cache/ChainCache.php`: 多级缓存

**测试:**
- `tests/di/`: 依赖注入测试
- `tests/web/`: Web 框架测试
- `tests/rpc/`: RPC 通信测试
- `tests/cache/`: 缓存系统测试

## 命名规范

**文件:**
- 配置: `*Configuration.php`（如 `WebConfiguration.php`）
- 属性: `*.php`，使用类名（如 `Controller.php`）
- 异常: `*Exception.php`（如 `UnauthorizedException.php`）
- 接口: `*Interface.php`（如 `CacheInterface.php`）
- 测试: `*Test.php`（如 `CacheTest.php`）

**类:**
- 抽象类: `Abstract*`（如 `AbstractController`）
- 组件基类: `Component`（属性的基类）
- 实现: 与接口匹配的普通名称
- 配置: `*Configuration`，实现 `DefinitionConfiguration`

**方法:**
- Bean 定义: `*Bean()`（如 `loggerBean()`）
- Getter/Setter: `get*()` / `set*()`（如 `getRequest()`）
- 工厂方法: `create*()`（如 `createCache()`）
- 测试方法: `test*()`（如 `testGetUser()`）

**属性:**
- 组件: `#[Component]`
- 配置: `#[Configuration]`
- 控制器: `#[Controller]`
- 路由: `#[GetMapping]`、`#[PostMapping]` 等
- Bean: `#[Bean]`

## 添加新代码的位置

**新功能模块:**
- 主要代码: `src/[feature]/`
- 配置: `src/[feature]/[Feature]Configuration.php`
- 测试: `tests/[feature]/`
- 属性: `src/[feature]/attribute/`

**新控制器:**
- 实现: `demo/src/` 或特定应用
- 模式: 继承 `AbstractController`
- 注解: `#[Controller]` 和路由属性
- 依赖: 通过构造函数注入

**新中间件:**
- 位置: `src/web/middleware/`
- 接口: 实现中间件接口
- 配置: 添加到 `WebConfiguration`
- 用法: 应用到路由或全局

**新传输器:**
- 位置: `src/rpc/transporter/`
- 接口: 实现 `TransporterInterface`
- 配置: 在 RPC 配置中注册
- 用法: 可用于 RPC 客户端

**新缓存实现:**
- 位置: `src/cache/`
- 接口: 实现 PSR-6/PSR-16
- 配置: 添加到 `CacheConfiguration`
- 用法: 通过容器注入可用

**新配置类:**
- 位置: 应用或模块特定
- 接口: 实现 `DefinitionConfiguration`
- 属性: 使用 `#[Configuration]`
- 注册: 添加到容器配置

**新测试:**
- 位置: `tests/[module]/`
- 基类: 继承 `kuiper\TestCase`
- 模式: Arrange-Act-Assert 结构
- Fixtures: 使用 `tests/[module]/fixtures/`

## 特殊目录

**demo/**:
- 用途: 展示框架用法的示例应用
- 生成: 否
- 提交: 是（框架的一部分）

**tests/**:
- 用途: 综合测试套件
- 生成: 否
- 提交: 是
- 结构: 与 src/ 组织结构镜像

**vendor/**:
- 用途: Composer 依赖
- 生成: 是
- 提交: 否（在 .gitignore 中）

**logs/** (demo/):
- 用途: 应用运行时日志
- 生成: 是
- 提交: 否（在 .gitignore 中）

---

*结构分析: 2026-03-03*
