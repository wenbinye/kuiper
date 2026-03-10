---
phase: 03-core-modules
plan: 02
type: execute
wave: 1
depends_on: []
files_modified:
  - docs/modules/di/index.md
  - docs/modules/di/container-config.md
  - docs/modules/di/component-scan.md
  - docs/modules/di/bean-definition.md
  - docs/modules/di/injection-modes.md
  - docs/modules/di/scopes.md
  - docs/modules/di/advanced.md
  - docs/modules/di/testing.md
autonomous: true
requirements:
  - DI-01
  - DI-02
  - DI-03
  - DI-04
  - DI-05
  - DI-06

must_haves:
  truths:
    - "开发者可以查看 DI 模块文档了解容器配置方法"
    - "开发者可以查看 DI 模块文档了解组件扫描机制"
    - "开发者可以查看 DI 模块文档了解 Bean 定义方式"
    - "开发者可以查看 DI 模块文档了解依赖注入模式"
    - "开发者可以查看 DI 模块文档了解作用域管理"
    - "开发者可以查看 DI 模块文档了解高级特性"
    - "开发者可以查看 DI 模块文档了解测试方法"
  artifacts:
    - path: "docs/modules/di/index.md"
      provides: "DI 模块概述文档"
      min_lines: 100
    - path: "docs/modules/di/container-config.md"
      provides: "容器配置指南"
      min_lines: 200
    - path: "docs/modules/di/component-scan.md"
      provides: "组件扫描说明"
      min_lines: 200
    - path: "docs/modules/di/bean-definition.md"
      provides: "Bean 定义文档"
      min_lines: 200
    - path: "docs/modules/di/injection-modes.md"
      provides: "依赖注入模式文档"
      min_lines: 200
    - path: "docs/modules/di/scopes.md"
      provides: "作用域管理文档"
      min_lines: 150
    - path: "docs/modules/di/advanced.md"
      provides: "高级特性文档"
      min_lines: 200
    - path: "docs/modules/di/testing.md"
      provides: "DI 模块测试用例"
      min_lines: 150
  key_links:
    - from: "docs/modules/di/container-config.md"
      to: "src/di/ContainerBuilder.php"
      via: "容器构建器引用"
      pattern: "ContainerBuilder"
    - from: "docs/modules/di/component-scan.md"
      to: "src/di/ComponentScanner.php"
      via: "组件扫描器引用"
      pattern: "ComponentScanner"
    - from: "docs/modules/di/bean-definition.md"
      to: "src/di/attribute/Bean.php"
      via: "Bean 属性引用"
      pattern: "#\[Bean\]"
---

<objective>
为 Kuiper 框架的依赖注入模块编写完整的使用文档，涵盖容器配置、组件扫描、Bean 定义、依赖注入模式、作用域管理、高级特性和测试。

目的：让开发者能够深入理解 DI 容器的工作原理，掌握依赖注入的各种模式，构建松耦合、可测试的应用。

输出：8 个 DI 模块文档文件，包含概述、容器配置、组件扫描、Bean 定义、注入模式、作用域、高级特性和测试。
</objective>

<execution_context>
@/home/yewenbin/.claude/get-shit-done/workflows/execute-plan.md
@/home/yewenbin/.claude/get-shit-done/templates/summary.md
</execution_context>

<context>
@.planning/STATE.md
@.planning/ROADMAP.md
@.planning/REQUIREMENTS.md
@.planning/phases/03-core-modules/03-CONTEXT.md
@.planning/phases/03-core-modules/03-RESEARCH.md
@.planning/codebase/ARCHITECTURE.md
@.planning/codebase/STRUCTURE.md

# 源码参考
@src/di/ContainerBuilder.php
@src/di/ComponentScanner.php
@src/di/attribute/
@src/di/ConfigurationDefinitionLoader.php

# 文档模式参考
@src/logger/README.md

# 现有文档参考
@docs/concepts/dependency-injection.md
@docs/concepts/attributes.md
@docs/guide/getting-started.md

# VitePress 配置
@docs/.vitepress/config.ts
</context>

<tasks>

<task type="auto">
  <name>Task 1: 创建 DI 模块概述和容器配置文档</name>
  <files>docs/modules/di/index.md, docs/modules/di/container-config.md</files>
  <action>
创建 DI 模块概述文档 (docs/modules/di/index.md) 和容器配置文档 (docs/modules/di/container-config.md)。

**概述文档 (index.md) 应包含：**
1. 模块简介：基于 PHP-DI 的依赖注入容器
2. 特性列表：自动装配、组件扫描、Bean 定义、作用域管理、延迟加载
3. 快速开始：最简单的依赖注入示例
4. 文档导航：各子文档的链接

**容器配置文档 (container-config.md) 应包含：**
1. 配置文件结构：src/container.php 的结构
2. component_scan 配置：扫描命名空间的配置
3. configuration 配置：配置类的注册
4. 容器构建选项：ContainerBuilder 的配置选项
5. 环境变量集成：如何在容器配置中使用环境变量
6. 配置优先级：不同配置源的优先级规则
7. 完整示例：一个完整的容器配置文件

**参考 src/di/ContainerBuilder.php 和 demo/src/container.php**

展示实际的配置文件示例，包括常见配置选项的使用。
  </action>
  <verify>
    <automated>ls -la docs/modules/di/ | grep -E "index.md|container-config.md"</automated>
    <automated>grep -c "component_scan" docs/modules/di/container-config.md | head -1</automated>
    <automated>grep -c "ContainerBuilder" docs/modules/di/container-config.md | head -1</automated>
  </verify>
  <done>
    - docs/modules/di/index.md 存在且包含模块概述
    - docs/modules/di/container-config.md 包含容器配置说明
    - 配置示例展示实际用法
  </done>
</task>

<task type="auto">
  <name>Task 2: 创建组件扫描和 Bean 定义文档</name>
  <files>docs/modules/di/component-scan.md, docs/modules/di/bean-definition.md</files>
  <action>
创建组件扫描文档 (docs/modules/di/component-scan.md) 和 Bean 定义文档 (docs/modules/di/bean-definition.md)。

**组件扫描文档应包含：**
1. 扫描机制：组件扫描的工作原理
2. #[Component] 属性：标记组件为可扫描
3. 扫描配置：在 container.php 中配置扫描命名空间
4. 命名空间规则：扫描路径与命名空间的对应关系
5. 扫描性能：大型项目的扫描优化
6. 排除规则：如何排除不需要扫描的类
7. 完整示例：多模块项目的组件扫描配置

**Bean 定义文档应包含：**
1. #[Configuration] 属性：标记配置类
2. #[Bean] 属性：标记 Bean 定义方法
3. Bean 方法规范：方法签名和返回值要求
4. 依赖注入：在 Bean 方法中注入其他 Bean
5. Bean 命名：自定义 Bean 名称
6. 条件化 Bean：基于条件创建 Bean
7. Bean 生命周期：Bean 的创建和销毁
8. 完整示例：数据库配置的 Bean 定义

**参考 src/di/ComponentScanner.php 和 src/di/attribute/Configuration.php, src/di/attribute/Bean.php**

展示实际的组件扫描和 Bean 定义示例，包括复杂依赖关系的配置。
  </action>
  <verify>
    <automated>grep -c "#\[Component\]" docs/modules/di/component-scan.md | head -1</automated>
    <automated>grep -c "#\[Configuration\]" docs/modules/di/bean-definition.md | head -1</automated>
    <automated>grep -c "#\[Bean\]" docs/modules/di/bean-definition.md | head -1</automated>
  </verify>
  <done>
    - 组件扫描文档包含扫描机制说明
    - Bean 定义文档包含完整的 Bean 定义示例
    - 示例展示复杂依赖关系配置
  </done>
</task>

<task type="auto">
  <name>Task 3: 创建依赖注入模式和作用域管理文档</name>
  <files>docs/modules/di/injection-modes.md, docs/modules/di/scopes.md</files>
  <action>
创建依赖注入模式文档 (docs/modules/di/injection-modes.md) 和作用域管理文档 (docs/modules/di/scopes.md)。

**依赖注入模式文档应包含：**
1. 构造函数注入：推荐的注入方式
2. Setter 注入：可选依赖的注入方式
3. 属性注入：不推荐的注入方式及原因
4. 接口注入：通过接口实现依赖注入
5. 依赖解析顺序：容器解析依赖的顺序
6. 循环依赖：循环依赖的问题和解决方案
7. 最佳实践：推荐的依赖注入模式

**作用域管理文档应包含：**
1. 单例作用域：默认作用域，全局唯一
2. 原型作用域：每次请求创建新实例
3. 请求作用域：Web 请求期间的单例
4. 自定义作用域：如何定义自定义作用域
5. 作用域配置：如何配置组件作用域
6. 作用域代理：处理作用域依赖问题
7. 完整示例：不同作用域的实际应用

**参考 src/di/ 和现有概念文档**

展示各种注入模式的实际使用场景和作用域的最佳实践。
  </action>
  <verify>
    <automated>grep -c "构造函数注入" docs/modules/di/injection-modes.md | head -1</automated>
    <automated>grep -c "单例" docs/modules/di/scopes.md | head -1</automated>
    <automated>grep -c "循环依赖" docs/modules/di/injection-modes.md | head -1</automated>
  </verify>
  <done>
    - 依赖注入模式文档包含所有注入模式说明
    - 作用域管理文档包含各种作用域的使用示例
    - 循环依赖问题有详细的解决方案
  </done>
</task>

<task type="auto">
  <name>Task 4: 创建高级特性和测试文档</name>
  <files>docs/modules/di/advanced.md, docs/modules/di/testing.md</files>
  <action>
创建高级特性文档 (docs/modules/di/advanced.md) 和测试文档 (docs/modules/di/testing.md)。

**高级特性文档应包含：**
1. 懒加载：延迟初始化组件
2. 别名：为组件定义别名
3. 装饰器：使用装饰器模式扩展功能
4. 工厂模式：使用工厂创建组件
5. 注入接口：注入接口而非实现
6. 可选依赖：处理可选依赖
7. 容器事件：监听容器事件
8. 性能优化：大型容器的优化技巧

**测试文档应包含：**
1. 单元测试：测试使用 DI 的组件
2. Mock 依赖：使用 Mock 对象替换真实依赖
3. 集成测试：测试容器配置
4. 测试最佳实践：DI 测试的推荐方法
5. 测试工具：测试 DI 的工具推荐
6. 完整示例：服务类的完整测试用例

**展示高级特性和测试的实际应用场景**
  </action>
  <verify>
    <automated>grep -c "懒加载" docs/modules/di/advanced.md | head -1</automated>
    <automated>grep -c "PHPUnit" docs/modules/di/testing.md | head -1</automated>
    <automated>grep -c "Mock" docs/modules/di/testing.md | head -1</automated>
  </verify>
  <done>
    - 高级特性文档包含所有高级功能的说明
    - 测试文档包含完整的测试示例
    - 示例展示实际应用场景
  </done>
</task>

</tasks>

<verification>
1. 所有文档文件存在于 docs/modules/di/ 目录
2. 每个文档遵循 src/logger/README.md 的结构模式
3. 所有代码示例包含 declare(strict_types=1) 和必要的 use 语句
4. 容器配置文档包含完整的配置文件示例
5. 组件扫描文档包含扫描机制说明
6. Bean 定义文档包含复杂的依赖关系示例
7. 依赖注入模式文档包含所有注入模式
8. 作用域管理文档包含各种作用域的使用
9. 文档使用中文编写
</verification>

<success_criteria>
- DI 模块文档覆盖了 DI-01 到 DI-06 所有需求
- 文档结构清晰，易于导航
- 示例代码完整可运行
- 文档内容与源码实现一致
- 开发者能够根据文档配置和使用 DI 容器
</success_criteria>

<output>
After completion, create `.planning/phases/03-core-modules/03-02-SUMMARY.md`
</output>
