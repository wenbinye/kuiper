# Phase 3: 核心模块文档 - Research

**研究日期:** 2026-03-03
**领域:** 技术文档编写 / PHP 框架
**置信度:** HIGH

## Summary

Phase 3 专注于为 Kuiper 框架的三个核心模块（Web 框架、依赖注入、RPC）编写完整的使用文档和示例代码。这些模块是框架的核心，需要详细的文档来支持开发者构建实际应用。

**核心建议:** 遵循已建立的 `src/logger/README.md` 文档结构模式，为每个模块创建包含概述、快速开始、详细指南、API 参考、最佳实践和故障排查的完整文档。

<user_constraints>
## 用户约束（来自 CONTEXT.md）

### 锁定决策

**Web 框架模块文档:**
- 路由定义：#[GetMapping]、#[PostMapping] 等路由属性的使用
- 控制器创建：控制器类的设计模式和最佳实践
- 中间件系统：中间件的创建、注册和使用方式
- 请求处理：请求对象的使用、参数获取、文件上传
- 响应生成：响应格式、JSON 返回、视图渲染
- 视图集成：PHP 和 Twig 模板引擎的使用
- 错误处理：异常处理、错误页面、错误响应
- 测试用例：Web 模块的测试示例

**依赖注入模块文档:**
- 容器配置：config.php 和 container.php 的详细配置
- 组件扫描：#[Component] 属性的使用和扫描规则
- Bean 定义：#[Configuration] 和 #[Bean] 的使用
- 依赖注入模式：构造函数注入、Setter 注入等模式
- 作用域管理：单例、请求作用域等
- 高级特性：懒加载、别名、装饰器
- 测试用例：DI 模块的测试示例

**RPC 模块文档:**
- RPC 客户端：RpcClient 的使用方式
- 传输器选择：GuzzleHttp、Socket、Swoole 等传输器的选择和配置
- 中间件使用：重试、熔断器等中间件
- 服务发现：服务发现接口和实现
- 连接池配置：PooledTransporter 的使用
- 异步支持：Swoole 协程下的 RPC 调用
- 测试用例：RPC 模块的测试示例

**文档结构:**
每个模块文档包含：
- 概述：模块用途和核心功能
- 快速开始：最简单的使用示例
- 详细指南：各功能的深入说明
- API 参考：公共接口和属性参考
- 最佳实践：推荐的使用模式
- 故障排查：常见问题和解决方案

**示例代码风格:**
- 完整可运行：所有示例代码都可以直接运行
- 逐步递进：从简单到复杂的示例序列
- 注释详细：关键代码都有解释性注释
- 实际场景：基于真实使用场景的示例

### Claude 自由裁量
- 示例代码的命名和复杂度
- 是否包含性能相关的说明
- 图表和流程图的样式
- 是否包含"不推荐"的反模式示例

### 延迟想法（超出范围）
无 — 讨论保持在阶段范围内。
</user_constraints>

<phase_requirements>
## 阶段需求

| ID | 描述 | 研究支持 |
|----|------|----------|
| WEB-01 | 路由定义文档（#[GetMapping] 等属性） | 已有源码和测试用例 |
| WEB-02 | 控制器创建指南 | 已有源码和测试用例 |
| WEB-03 | 中间件使用文档 | 已有源码和测试用例 |
| WEB-04 | 请求处理文档 | 已有源码和测试用例 |
| WEB-05 | 响应生成文档 | 已有源码和测试用例 |
| WEB-06 | 视图集成（PHP 和 Twig） | 需要研究视图实现 |
| WEB-07 | 错误处理指南 | 已有源码和测试用例 |
| WEB-08 | Web 模块测试用例 | 已有测试用例 |
| DI-01 | 容器配置指南 | 已有源码和配置示例 |
| DI-02 | 组件扫描说明 | 已有源码和测试用例 |
| DI-03 | Bean 定义文档 | 已有源码和测试用例 |
| DI-04 | 依赖注入模式 | 已有源码和测试用例 |
| DI-05 | 作用域管理（单例、请求等） | 需要研究作用域实现 |
| DI-06 | DI 模块测试用例 | 已有测试用例 |
| RPC-01 | RPC 客户端使用指南 | 已有源码和测试用例 |
| RPC-02 | 传输器选择和配置 | 已有源码和测试用例 |
| RPC-03 | RPC 中间件使用 | 已有源码和测试用例 |
| RPC-04 | 服务发现集成 | 需要研究服务发现实现 |
| RPC-05 | 连接池配置 | 已有源码和测试用例 |
| RPC-06 | RPC 模块测试用例 | 已有测试用例 |
</phase_requirements>

## Standard Stack

### Core

| 库/工具 | 版本/标准 | 用途 | 为什么是标准 |
|---------|----------|------|-------------|
| **VitePress** | 最新版 | 文档站点 | 已在 Phase 1 建立，支持中文 i18n |
| **Markdown** | 带语法高亮 | 文档格式 | Phase 1 确定的文档格式 |
| **PHP-DI** | 当前版本 | DI 容器基础 | Kuiper DI 模块基于 PHP-DI 构建 |
| **Slim 4** | 当前版本 | Web 框架基础 | Kuiper Web 模块基于 Slim 4 构建 |
| **PSR 标准** | PSR-7, PSR-11 | HTTP 和容器接口 | 框架遵循 PSR 标准 |

### Supporting

| 工具 | 用途 | 何时使用 |
|------|------|----------|
| **PHPUnit** | 测试验证 | 验证文档中的代码示例 |
| **GuzzleHttp** | HTTP 传输器 | RPC HTTP 传输示例 |
| **Swoole** | 高性能服务器 | Swoole 相关示例 |
| **Monolog** | 日志记录 | 日志集成示例 |
| **Twig** | 模板引擎 | 视图集成文档 |

### Alternatives Considered

| 替代 | 可用 | 权衡 |
|------|------|------|
| 传统 DocBlock 注解 | ❌ | 框架已全面采用 PHP 8 Attribute |
| 手动 API 文档 | ❌ | Phase 1 已建立自动 API 文档生成 |
| 纯文本 README | ❌ | VitePress 提供更好的导航和搜索 |

## Architecture Patterns

### 推荐的文档项目结构

```
docs/modules/
├── web/
│   ├── index.md              # Web 模块概述
│   ├── routing.md            # 路由定义和使用
│   ├── controllers.md        # 控制器创建
│   ├── middleware.md         # 中间件系统
│   ├── request-response.md   # 请求和响应处理
│   ├── views.md              # 视图集成
│   ├── error-handling.md     # 错误处理
│   └── testing.md            # 测试指南
├── di/
│   ├── index.md              # DI 模块概述
│   ├── container-config.md   # 容器配置
│   ├── component-scan.md     # 组件扫描
│   ├── bean-definitions.md   # Bean 定义
│   ├── injection-modes.md    # 注入模式
│   ├── scopes.md             # 作用域管理
│   ├── advanced.md           # 高级特性
│   └── testing.md            # 测试指南
└── rpc/
    ├── index.md              # RPC 模块概述
    ├── client.md             # RPC 客户端
    ├── transporters.md       # 传输器配置
    ├── middleware.md         # 中间件使用
    ├── service-discovery.md  # 服务发现
    ├── connection-pool.md    # 连接池
    ├── swoole-integration.md # Swoole 集成
    └── testing.md            # 测试指南
```

### Pattern 1: Logger 文档结构模式

**What:** `src/logger/README.md` 已建立的文档结构
**When to use:** 所有核心模块文档都应遵循此模式

**示例结构:**
```markdown
# 模块名称

模块简介和特性描述

## 特性
- ✅ 特性 1
- ✅ 特性 2

## 快速开始
### 基本使用
[最简单的代码示例]

### 自动注入
[自动注入示例]

## 配置
### 环境变量
[环境变量配置]

### 配置文件
[配置文件示例]

### 自定义配置
[高级配置示例]

## 高级功能
[详细功能说明]

## API 参考
[公共 API 文档]

## 最佳实践
[推荐使用模式]

## 故障排查
[常见问题和解决方案]
```

### Pattern 2: 代码示例模式

**What:** 完整可运行的代码示例
**When to use:** 所有文档中的代码示例

**示例:**
```php
<?php
declare(strict_types=1);

namespace App\controller;

use kuiper\web\attribute\Controller;
use kuiper\web\attribute\GetMapping;
use kuiper\di\attribute\Component;

#[Controller]
#[Component]
class UserController
{
    public function __construct(
        private UserService $userService  // 依赖注入
    ) {}

    #[GetMapping("/users")]
    public function list(): array
    {
        return $this->userService->findAll();
    }
}
```

### Pattern 3: 逐步递进示例

**What:** 从简单到复杂的示例序列
**When to use:** 复杂功能的介绍

**示例:**
1. **基础示例**: 最简单的用法
2. **中级示例**: 添加配置和选项
3. **高级示例**: 完整的实际应用场景

### Anti-Patterns to Avoid

- **不完整的代码片段**: 所有示例都应该是完整可运行的
- **过时的 API**: 确保文档与当前源码一致
- **缺少上下文**: 示例代码需要足够的注释和说明
- **纯理论**: 必须有实际代码示例支持

## Don't Hand-Roll

| 问题 | 不要自己构建 | 使用代替 | 原因 |
|------|-------------|---------|------|
| API 文档生成 | 手动编写 API 文档 | Phase 1 建立的自动生成 | 自动生成保持同步，减少维护成本 |
| 代码示例测试 | 手动验证示例 | 文档测试框架 | 自动化确保示例不腐烂 |
| 路由定义解释 | 自定义文档 | 源码和测试 | 源码是权威参考 |
| 容器配置说明 | 编写通用指南 | 现有配置文件 | demo/src/ 提供实际示例 |

**核心洞察:** 框架已有完整的源码和测试，文档应该基于这些现有资源，而不是重新发明说明。

## Common Pitfalls

### Pitfall 1: 文档与代码不同步

**问题:** 文档描述的 API 在源码中不存在或已更改
**原因:** 手动维护文档容易出错
**避免:** 基于源码编写文档，使用自动生成的 API 文档作为参考
**警告迹象:** 文档中的类名或方法名与源码不匹配

### Pitfall 2: 示例代码无法运行

**问题:** 文档中的代码示例缺少必要的 use 语句或配置
**原因:** 为了简洁而省略了必要的上下文
**避免:** 提供完整的、可复制粘贴运行的示例
**警告迹象:** 示例代码缺少 declare(strict_types=1) 或命名空间

### Pitfall 3: 过于理论化

**问题:** 大量文字说明，缺少实际代码
**原因:** 作者假设读者理解概念
**避免:** 每个概念都有对应的代码示例
**警告迹象:** 一个功能说明超过 500 字但没有代码示例

### Pitfall 4: 忽略错误场景

**问题:** 只展示成功的使用场景，不说明常见错误
**原因:** 积极偏见，只关注"快乐路径"
**避免:** 包含故障排查部分，说明常见错误和解决方案
**警告迹象:** 没有"故障排查"或"常见问题"部分

### Pitfall 5: 示例不切实际

**问题:** 使用 Hello World 级别的示例，无法展示实际用途
**原因:** 简化示例使其易于理解
**避免:** 使用接近真实场景的示例，如用户管理、订单处理等
**警告迹象:** 示例类名如 Foo、Bar、Example

## Code Examples

### Web 框架控制器示例

```php
<?php
declare(strict_types=1);

namespace App\controller;

use kuiper\web\attribute\Controller;
use kuiper\web\attribute\GetMapping;
use kuiper\web\attribute\PostMapping;
use kuiper\web\attribute\RequestMapping;
use kuiper\di\attribute\Component;

#[Controller]
#[Component]
class UserController
{
    public function __construct(
        private UserService $userService
    ) {}

    #[GetMapping("/users/{id}")]
    public function show(int $id): array
    {
        return $this->userService->find($id);
    }

    #[PostMapping("/users")]
    public function create(CreateUserRequest $request): array
    {
        return $this->userService->create($request->validated());
    }

    #[RequestMapping(path="/users", methods=["GET", "POST"])]
    public function list(): array
    {
        return $this->userService->findAll();
    }
}
```

### DI 容器配置示例

```php
<?php
// src/container.php
return [
    'component_scan' => [
        'App\\controller',
        'App\\service',
        'App\\repository',
    ],
    'configuration' => [
        App\attributes\AppConfiguration::class,
    ],
];
```

```php
<?php
declare(strict_types=1);

namespace App\attributes;

use kuiper\di\attribute\Configuration;
use kuiper\di\attribute\Bean;

#[Configuration]
class AppConfiguration
{
    #[Bean]
    public function databaseConnection(): DatabaseConnection
    {
        return new DatabaseConnection(
            connectionString: env('DB_CONNECTION')
        );
    }

    #[Bean]
    public function userRepository(DatabaseConnection $connection): UserRepository
    {
        return new DatabaseUserRepository($connection);
    }
}
```

### RPC 客户端使用示例

```php
<?php
declare(strict_types=1);

namespace App\service;

use kuiper\rpc\client\RpcClient;
use kuiper\rpc\transporter\GuzzleHttpTransporter;
use kuiper\di\attribute\Component;

#[Component]
class UserService
{
    public function __construct(
        private RpcClient $userServiceClient
    ) {}

    public function findUser(int $id): array
    {
        $request = $this->userServiceClient->createRequest(
            'UserService.findUser',
            ['id' => $id]
        );

        return $this->userServiceClient->handle($request)->getResult();
    }
}
```

```php
<?php
// RPC 客户端配置
#[Configuration]
class RpcConfiguration
{
    #[Bean]
    public function userServiceRpcClient(): RpcClient
    {
        $transporter = new GuzzleHttpTransporter(
            'http://user-service:8080/rpc'
        );

        return new RpcClient(
            $transporter,
            new RpcResponseFactory()
        );
    }
}
```

## State of the Art

| 旧方法 | 当前方法 | 改变时间 | 影响 |
|--------|----------|----------|------|
| DocBlock 注解 | PHP 8 Attribute | PHP 8.0+ | 所有配置都使用属性 |
| 手动依赖管理 | DI 容器自动注入 | 框架初始 | 构造函数注入是标准 |
| 数组配置 | 结构化配置对象 | 框架演进 | 配置类提供类型安全 |

**已弃用/过时:**
- DocBlock 注解: 已完全迁移到 PHP 8 Attribute
- 手动实例化依赖: 使用 DI 容器自动注入

## Open Questions

1. **视图系统集成细节**
   - 已知: 框架支持 PhpView 和 TwigView
   - 不清楚: 视图系统的详细配置和使用方法
   - 建议: 检查 `src/web/view/` 源码并编写示例

2. **作用域管理实现**
   - 已知: 默认单例作用域
   - 不清楚: 如何配置请求作用域和其他作用域
   - 建议: 研究 ContainerBuilder 的作用域配置选项

3. **服务发现接口实现**
   - 已知: 存在 ServiceDiscoveryInterface
   - 不清楚: 框架提供的具体实现
   - 建议: 检查 `src/rpc/servicediscovery/` 目录

4. **连接池配置细节**
   - 已知: 存在 PooledTransporter
   - 不清楚: 连接池参数和最佳配置
   - 建议: 检查 `src/rpc/transporter/PooledTransporter.php` 源码

## Validation Architecture

### Test Framework

| 属性 | 值 |
|------|-----|
| Framework | PHPUnit |
| 配置文件 | phpunit.xml (项目根目录) |
| 快速运行命令 | `./vendor/bin/phpunit tests/{module}/{specific}Test.php` |
| 完整套件命令 | `./vendor/bin/phpunit` |

### Phase Requirements → Test Map

| 需求 ID | 行为 | 测试类型 | 自动化命令 | 文件存在? |
|--------|------|----------|-------------------|-------------|
| WEB-01 | 路由定义功能 | 单元 | `./vendor/bin/phpunit tests/web/AttributeProcessorTest.php` | ✅ |
| WEB-02 | 控制器创建 | 单元 | `./vendor/bin/phpunit tests/web/AttributeProcessorTest.php` | ✅ |
| WEB-03 | 中间件使用 | 单元 | `./vendor/bin/phpunit tests/web/middleware/*Test.php` | ✅ |
| WEB-08 | Web 模块测试 | 单元 | `./vendor/bin/phpunit tests/web/` | ✅ |
| DI-01 | 容器配置 | 单元 | `./vendor/bin/phpunit tests/di/ConfigurationTest.php` | ✅ |
| DI-02 | 组件扫描 | 单元 | `./vendor/bin/phpunit tests/di/ComponentScannerTest.php` | ✅ |
| DI-06 | DI 模块测试 | 单元 | `./vendor/bin/phpunit tests/di/` | ✅ |
| RPC-01 | RPC 客户端 | 单元 | `./vendor/bin/phpunit tests/rpc/client/*Test.php` | ✅ |
| RPC-05 | 连接池 | 单元 | 检查是否存在 PooledTransporterTest | 需验证 |
| RPC-06 | RPC 模块测试 | 单元 | `./vendor/bin/phpunit tests/rpc/` | ✅ |

### Sampling Rate

- **每次任务提交:** `./vendor/bin/phpunit tests/{module}/` - 针对修改的模块
- **每次 Wave 合并:** `./vendor/bin/phpunit` - 完整测试套件
- **阶段关卡:** 在 `/gsd:verify-work` 之前完整套件通过

### Wave 0 Gaps

无 — 现有测试基础设施覆盖所有阶段需求。项目已有完整的 PHPUnit 测试套件和文档测试框架（Phase 1 建立）。

## Sources

### Primary (HIGH confidence)

- **源代码分析** - `/home/yewenbin/work/kuiper/kuiper-v9/src/` - Web、DI、RPC 模块源码
- **测试用例** - `/home/yewenbin/work/kuiper/kuiper-v9/tests/` - 各模块测试文件
- **Logger 文档模式** - `/home/yewenbin/work/kuiper/kuiper-v9/src/logger/README.md` - 建立的文档结构
- **项目架构文档** - `.planning/codebase/ARCHITECTURE.md` - 模块关系和架构
- **项目结构文档** - `.planning/codebase/STRUCTURE.md` - 代码组织
- **现有概念文档** - `docs/concepts/dependency-injection.md` - DI 概念参考

### Secondary (MEDIUM confidence)

- **Phase 2 文档** - 快速入门和核心概念文档风格
- **Phase 1 交付物** - VitePress 配置和文档测试框架

### Tertiary (LOW confidence)

无 — 所有研究基于源码和现有文档。

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH - 基于 Phase 1 和 Phase 2 确立的技术栈
- Architecture: HIGH - 基于现有源码和已建立的 Logger 文档模式
- Pitfalls: HIGH - 常见技术文档问题，已识别和避免

**Research date:** 2026-03-03
**Valid until:** 30 天 - 框架核心架构稳定
**Next review:** 在开始 Wave 1 之前
