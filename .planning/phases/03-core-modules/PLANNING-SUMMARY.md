# Phase 3: 核心模块文档 - 规划总结

**规划日期:** 2026-03-03
**规划者:** GSD Planner
**状态:** 规划完成，准备执行

## 概述

Phase 3 为 Kuiper 框架的三个核心模块（Web 框架、依赖注入、RPC）编写完整的使用文档和示例代码。本阶段分为 3 个独立可执行的计划，每个计划专注于一个模块，可以并行执行。

## 阶段需求映射

本阶段覆盖以下需求：

### Web 框架模块 (WEB-01 到 WEB-08)
- WEB-01: 路由定义文档（#[GetMapping] 等属性）
- WEB-02: 控制器创建指南
- WEB-03: 中间件使用文档
- WEB-04: 请求处理文档
- WEB-05: 响应生成文档
- WEB-06: 视图集成（PHP 和 Twig）
- WEB-07: 错误处理指南
- WEB-08: Web 模块测试用例

### 依赖注入模块 (DI-01 到 DI-06)
- DI-01: 容器配置指南
- DI-02: 组件扫描说明
- DI-03: Bean 定义文档
- DI-04: 依赖注入模式
- DI-05: 作用域管理（单例、请求等）
- DI-06: DI 模块测试用例

### RPC 框架模块 (RPC-01 到 RPC-06)
- RPC-01: RPC 客户端使用指南
- RPC-02: 传输器选择和配置
- RPC-03: RPC 中间件使用
- RPC-04: 服务发现集成
- RPC-05: 连接池配置
- RPC-06: RPC 模块测试用例

## 计划分解

### Plan 03-01: Web 框架模块文档

**文件:** `.planning/phases/03-core-modules/PLAN.md`
**Wave:** 1
**依赖:** 无
**自主执行:** 是

**交付物:**
- `docs/modules/web/index.md` - Web 模块概述
- `docs/modules/web/routing.md` - 路由定义文档
- `docs/modules/web/controller.md` - 控制器创建指南
- `docs/modules/web/middleware.md` - 中间件使用文档
- `docs/modules/web/request-response.md` - 请求响应处理文档
- `docs/modules/web/views.md` - 视图集成文档
- `docs/modules/web/error-handling.md` - 错误处理指南
- `docs/modules/web/testing.md` - Web 模块测试用例

**任务:**
1. Task 1: 创建 Web 模块概述和路由定义文档
2. Task 2: 创建控制器和中间件文档
3. Task 3: 创建请求响应、视图、错误处理和测试文档

### Plan 03-02: 依赖注入模块文档

**文件:** `.planning/phases/03-core-modules/PLAN-02.md`
**Wave:** 1
**依赖:** 无
**自主执行:** 是

**交付物:**
- `docs/modules/di/index.md` - DI 模块概述
- `docs/modules/di/container-config.md` - 容器配置指南
- `docs/modules/di/component-scan.md` - 组件扫描说明
- `docs/modules/di/bean-definition.md` - Bean 定义文档
- `docs/modules/di/injection-modes.md` - 依赖注入模式文档
- `docs/modules/di/scopes.md` - 作用域管理文档
- `docs/modules/di/advanced.md` - 高级特性文档
- `docs/modules/di/testing.md` - DI 模块测试用例

**任务:**
1. Task 1: 创建 DI 模块概述和容器配置文档
2. Task 2: 创建组件扫描和 Bean 定义文档
3. Task 3: 创建依赖注入模式和作用域管理文档
4. Task 4: 创建高级特性和测试文档

### Plan 03-03: RPC 框架模块文档

**文件:** `.planning/phases/03-core-modules/PLAN-03.md`
**Wave:** 1
**依赖:** 无
**自主执行:** 是

**交付物:**
- `docs/modules/rpc/index.md` - RPC 模块概述
- `docs/modules/rpc/client.md` - RPC 客户端使用指南
- `docs/modules/rpc/transporters.md` - 传输器选择和配置文档
- `docs/modules/rpc/middleware.md` - RPC 中间件使用文档
- `docs/modules/rpc/service-discovery.md` - 服务发现集成文档
- `docs/modules/rpc/connection-pool.md` - 连接池配置文档
- `docs/modules/rpc/swoole-integration.md` - Swoole 集成文档
- `docs/modules/rpc/testing.md` - RPC 模块测试用例

**任务:**
1. Task 1: 创建 RPC 模块概述和客户端文档
2. Task 2: 创建传输器和中间件文档
3. Task 3: 创建服务发现和连接池文档
4. Task 4: 创建 Swoole 集成和测试文档

## 并行执行策略

三个计划都分配到 Wave 1，因为它们之间没有依赖关系：

```
Plan 03-01 (Web) ───┐
                    ├──> 并行执行
Plan 03-02 (DI)  ───┤
                    │
Plan 03-03 (RPC) ───┘
```

**文件所有权:**
- Plan 03-01: `docs/modules/web/*`
- Plan 03-02: `docs/modules/di/*`
- Plan 03-03: `docs/modules/rpc/*`

无文件重叠，可安全并行执行。

## 文档结构模式

所有模块文档遵循 `src/logger/README.md` 的结构模式：

```markdown
# 模块名称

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

## VitePress 配置更新

已更新 `docs/.vitepress/config.ts` 添加侧边栏导航：

- DI 模块：8 个文档条目
- Web 模块：8 个文档条目
- RPC 模块：8 个文档条目

## 质量标准

### 内容质量
- 所有示例代码完整可运行
- 包含 `declare(strict_types=1)` 和必要的 `use` 语句
- 基于实际源码实现编写
- 注释详细，关键代码有解释性注释

### 文档完整性
- 每个模块包含概述、快速开始、详细指南、API 参考、最佳实践、故障排查
- 涵盖所有阶段需求
- 示例代码从简单到复杂逐步递进

### 一致性
- 遵循已建立的文档模式
- 与 Phase 2 文档风格一致
- 术语和命名统一

## 成功标准

Phase 3 完成后：
1. 所有 20 个需求 (WEB-01 到 WEB-08, DI-01 到 DI-06, RPC-01 到 RPC-06) 都有对应文档
2. 开发者可以查看文档创建 Web 控制器并定义路由
3. 开发者可以查看文档使用依赖注入的属性
4. 开发者可以查看文档配置和使用 RPC 客户端
5. 每个模块的文档都包含可运行的测试用例

## 下一步

Phase 3 规划完成，可以开始执行：
1. 使用 `/gsd:execute-phase` 开始执行计划
2. 三个计划可以并行执行以提高效率
3. 执行完成后进入 Phase 4: 支撑模块和发布准备

---

**规划完成时间:** 2026-03-03
**预计执行时间:** 每个 Plan 约 4-6 小时
**总预计时间:** 4-6 小时（并行执行）
