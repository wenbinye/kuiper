---
phase: 04-support-modules-release
plan: 03
type: execute
wave: 1
depends_on: []
files_modified:
  - docs/modules/reflection/index.md
  - docs/modules/reflection/type-parsing.md
  - docs/modules/reflection/phpdoc-processing.md
  - docs/modules/reflection/testing.md
  - docs/modules/swoole/index.md
  - docs/modules/swoole/installation.md
  - docs/modules/swoole/coroutine.md
  - docs/modules/swoole/connection-pool.md
  - docs/modules/swoole/testing.md
autonomous: true
requirements:
  - REFLECT-01
  - REFLECT-02
  - REFLECT-03
  - SWOOLE-01
  - SWOOLE-02
  - SWOOLE-03
  - SWOOLE-04

must_haves:
  truths:
    - "开发者可以查看反射模块文档了解类型解析使用"
    - "开发者可以查看反射模块文档了解 PHPDoc 处理"
    - "开发者可以查看反射模块文档了解测试方法"
    - "开发者可以查看 Swoole 模块文档了解安装和配置"
    - "开发者可以查看 Swoole 模块文档了解协程使用"
    - "开发者可以查看 Swoole 模块文档了解连接池配置"
    - "开发者可以查看 Swoole 模块文档了解测试方法"
  artifacts:
    - path: "docs/modules/reflection/index.md"
      provides: "反射模块概述文档"
      min_lines: 100
    - path: "docs/modules/reflection/type-parsing.md"
      provides: "类型解析文档"
      min_lines: 300
    - path: "docs/modules/reflection/phpdoc-processing.md"
      provides: "PHPDoc 处理文档"
      min_lines: 250
    - path: "docs/modules/reflection/testing.md"
      provides: "反射模块测试用例"
      min_lines: 150
    - path: "docs/modules/swoole/index.md"
      provides: "Swoole 模块概述文档"
      min_lines: 100
    - path: "docs/modules/swoole/installation.md"
      provides: "Swoole 安装和配置文档"
      min_lines: 200
    - path: "docs/modules/swoole/coroutine.md"
      provides: "协程使用文档"
      min_lines: 300
    - path: "docs/modules/swoole/connection-pool.md"
      provides: "连接池配置文档"
      min_lines: 350
    - path: "docs/modules/swoole/testing.md"
      provides: "Swoole 模块测试用例"
      min_lines: 150
  key_links:
    - from: "docs/modules/reflection/type-parsing.md"
      to: "src/reflection/ReflectionType.php"
      via: "类型解析引用"
      pattern: "ReflectionType"
    - from: "docs/modules/reflection/phpdoc-processing.md"
      to: "src/reflection/ReflectionDocBlockFactory.php"
      via: "PHPDoc 处理引用"
      pattern: "ReflectionDocBlockFactory"
    - from: "docs/modules/swoole/coroutine.md"
      to: "src/swoole/coroutine/Coroutine.php"
      via: "协程引用"
      pattern: "Coroutine"
    - from: "docs/modules/swoole/connection-pool.md"
      to: "src/swoole/pool/DefaultConnectionPool.php"
      via: "连接池引用"
      pattern: "DefaultConnectionPool"
---

<objective>
为 Kuiper 框架的反射工具和 Swoole 集成模块编写完整的使用文档。

反射模块：涵盖类型解析、PHPDoc 处理和测试。
Swoole 模块：涵盖安装配置、协程使用、连接池管理和测试。

目的：让开发者能够掌握反射工具的使用和 Swoole 高性能特性的集成。

输出：9 个文档文件，反射模块 4 个，Swoole 模块 5 个。
</objective>

<execution_context>
@/home/yewenbin/.claude/get-shit-done/workflows/execute-plan.md
@/home/yewenbin/.claude/get-shit-done/templates/summary.md
</execution_context>

<context>
@.planning/STATE.md
@.planning/ROADMAP.md
@.planning/REQUIREMENTS.md
@.planning/phases/04-support-modules-release/04-CONTEXT.md
@.planning/phases/04-support-modules-release/04-RESEARCH.md
@.planning/codebase/ARCHITECTURE.md
@.planning/codebase/STRUCTURE.md

# 源码参考
@src/reflection/ReflectionType.php
@src/reflection/parser/PhpstanTypeParser.php
@src/reflection/ReflectionDocBlockFactory.php
@src/swoole/SwooleHelper.php
@src/swoole/coroutine/Coroutine.php
@src/swoole/pool/DefaultConnectionPool.php
@src/swoole/pool/PoolConfig.php

# 文档模式参考
@src/logger/README.md

# VitePress 配置
@docs/.vitepress/config.ts
</context>

<tasks>

<task type="auto">
  <name>Task 1: 创建反射模块概述和类型解析文档</name>
  <files>docs/modules/reflection/index.md, docs/modules/reflection/type-parsing.md</files>
  <action>
创建反射模块概述文档 (docs/modules/reflection/index.md) 和类型解析文档 (docs/modules/reflection/type-parsing.md)。

**概述文档 (index.md) 应包含：**
1. 模块简介：反射工具的用途和特性
2. 特性列表：PHP 8 类型解析、PHPDoc 处理、类型过滤器
3. 架构设计：类型系统、解析器、过滤器的架构
4. 快速开始：最简单的类型解析示例
5. 文档导航：各子文档的链接

**类型解析文档 (type-parsing.md) 应包含：**
1. ReflectionType：PHP 类型解析类
2. 类型字符串解析：解析各种类型字符串
3. 从 PHP 反射创建：从 ReflectionType 创建
4. 类型检查：isXXX() 方法
5. 类型名称：获取类型名称
6. 类型系统：PHP 类型的层次结构
7. 类型过滤器：类型过滤器系统的使用
8. 完整示例：类型解析的实际应用

**参考 src/reflection/ReflectionType.php 和 src/reflection/type/**

展示类型解析的实际使用场景。
  </action>
  <verify>
    <automated>ls -la docs/modules/reflection/ | grep -E "index.md|type-parsing.md"</automated>
    <automated>grep -c "ReflectionType" docs/modules/reflection/type-parsing.md | head -1</automated>
    <automated>grep -c "类型" docs/modules/reflection/type-parsing.md | head -1</automated>
  </verify>
  <done>
    - docs/modules/reflection/index.md 存在且包含模块概述
    - 类型解析文档包含所有主要类型说明
    - 示例展示实际使用场景
  </done>
</task>

<task type="auto">
  <name>Task 2: 创建 PHPDoc 处理和测试文档</name>
  <files>docs/modules/reflection/phpdoc-processing.md, docs/modules/reflection/testing.md</files>
  <action>
创建 PHPDoc 处理文档 (docs/modules/reflection/phpdoc-processing.md) 和测试文档 (docs/modules/reflection/testing.md)。

**PHPDoc 处理文档应包含：**
1. PHPDoc 概述：PHPDoc 注解的作用
2. ReflectionDocBlockFactory：PHPDoc 解析工厂
3. 解析类 PHPDoc：解析类的文档注解
4. 解析方法 PHPDoc：解析方法的文档注解
5. 解析属性 PHPDoc：解析属性的文档注解
6. PhpstanTypeParser：PHPStan 类型解析器
7. 类型注解：@var、@param、@return 的解析
8. 完整示例：PHPDoc 解析的实际应用

**测试文档应包含：**
1. 类型解析测试：测试类型解析功能
2. PHPDoc 解析测试：测试 PHPDoc 解析
3. 类型过滤器测试：测试类型过滤器
4. 完整示例：反射工具的测试用例

**参考 src/reflection/ReflectionDocBlockFactory.php 和 src/reflection/parser/PhpstanTypeParser.php**

展示 PHPDoc 处理的实际使用场景和测试方法。
  </action>
  <verify>
    <automated>grep -c "ReflectionDocBlockFactory" docs/modules/reflection/phpdoc-processing.md | head -1</automated>
    <automated>grep -c "PhpstanTypeParser" docs/modules/reflection/phpdoc-processing.md | head -1</automated>
    <automated>grep -c "@var" docs/modules/reflection/phpdoc-processing.md | head -1</automated>
  </verify>
  <done>
    - PHPDoc 处理文档包含所有主要功能
    - 测试文档包含完整的测试示例
    - 示例展示实际应用场景
  </done>
</task>

<task type="auto">
  <name>Task 3: 创建 Swoole 模块概述和安装配置文档</name>
  <files>docs/modules/swoole/index.md, docs/modules/swoole/installation.md</files>
  <action>
创建 Swoole 模块概述文档 (docs/modules/swoole/index.md) 和安装配置文档 (docs/modules/swoole/installation.md)。

**概述文档 (index.md) 应包含：**
1. 模块简介：Swoole 集成的用途和特性
2. 特性列表：协程支持、连接池、并发原语
3. 架构设计：Swoole 集成的架构
4. 快速开始：最简单的 Swoole 使用示例
5. 文档导航：各子文档的链接

**安装配置文档 (installation.md) 应包含：**
1. Swoole 简介：Swoole 是什么
2. 环境要求：PHP 版本、系统要求
3. 安装 Swoole：通过 PECL 安装
4. 编译安装：从源码编译安装
5. 验证安装：检查 Swoole 是否可用
6. SwooleHelper：Swoole 辅助工具类
7. 配置选项：Swoole 相关配置
8. 常见问题：安装和配置的常见问题
9. 完整示例：Swoole 环境的配置

**参考 src/swoole/SwooleHelper.php**

展示 Swoole 的安装和配置方法。
  </action>
  <verify>
    <automated>ls -la docs/modules/swoole/ | grep -E "index.md|installation.md"</automated>
    <automated>grep -c "Swoole" docs/modules/swoole/installation.md | head -1</automated>
    <automated>grep -c "SwooleHelper" docs/modules/swoole/installation.md | head -1</automated>
  </verify>
  <done>
    - docs/modules/swoole/index.md 存在且包含模块概述
    - 安装配置文档包含详细的安装步骤
    - 常见问题有详细的解决方案
  </done>
</task>

<task type="auto">
  <name>Task 4: 创建协程使用和连接池文档</name>
  <files>docs/modules/swoole/coroutine.md, docs/modules/swoole/connection-pool.md</files>
  <action>
创建协程使用文档 (docs/modules/swoole/coroutine.md) 和连接池文档 (docs/modules/swoole/connection-pool.md)。

**协程使用文档应包含：**
1. 协程概述：什么是协程
2. Coroutine::isEnabled()：检测协程环境
3. Coroutine::getCoroutineId()：获取协程 ID
4. Channel：协程通道通信
5. 并发原语：Lock、Counter 等
6. 协程注意事项：协程环境下的特殊注意事项
7. 性能优势：协程相比传统方式的优势
8. 完整示例：协程的实际应用

**连接池文档应包含：**
1. 连接池概述：连接池的作用和优势
2. DefaultConnectionPool：默认连接池实现
3. PoolConfig：连接池配置
4. 连接创建：连接的创建方法
5. 连接复用：连接的复用机制
6. 连接销毁：连接的销毁策略
7. 连接池监控：连接池状态监控
8. 连接池健康检查：连接健康检查
9. 连接池配置：连接池参数详解
10. 连接池最佳实践：连接池的使用建议
11. 完整示例：连接池的配置和使用

**参考 src/swoole/coroutine/ 和 src/swoole/pool/**

展示协程和连接池的实际使用场景。
  </action>
  <verify>
    <automated>grep -c "Coroutine::isEnabled" docs/modules/swoole/coroutine.md | head -1</automated>
    <automated>grep -c "Channel" docs/modules/swoole/coroutine.md | head -1</automated>
    <automated>grep -c "DefaultConnectionPool" docs/modules/swoole/connection-pool.md | head -1</automated>
    <automated>grep -c "PoolConfig" docs/modules/swoole/connection-pool.md | head -1</automated>
  </verify>
  <done>
    - 协程文档包含所有主要功能
    - 连接池文档包含详细的配置说明
    - 最佳实践有详细的建议
  </done>
</task>

<task type="auto">
  <name>Task 5: 创建 Swoole 模块测试文档</name>
  <files>docs/modules/swoole/testing.md</files>
  <action>
创建 Swoole 模块测试文档 (docs/modules/swoole/testing.md)。

**测试文档应包含：**
1. 协程环境测试：检测协程环境
2. 协程测试：测试协程功能
3. 连接池测试：测试连接池功能
4. 并发测试：测试并发原语
5. 测试注意事项：Swoole 环境下的测试注意事项
6. 完整示例：Swoole 功能的完整测试用例

**参考 tests/swoole/**

展示 Swoole 功能的测试方法。
  </action>
  <verify>
    <automated>grep -c "协程" docs/modules/swoole/testing.md | head -1</automated>
    <automated>grep -c "连接池" docs/modules/swoole/testing.md | head -1</automated>
  </verify>
  <done>
    - 测试文档包含协程和连接池的测试
    - 测试注意事项有详细说明
    - 示例展示实际测试场景
  </done>
</task>

</tasks>

<verification>
1. 所有文档文件存在于 docs/modules/reflection/ 和 docs/modules/swoole/ 目录
2. 每个文档遵循 src/logger/README.md 的结构模式
3. 所有代码示例包含 declare(strict_types=1) 和必要的 use 语句
4. 类型解析文档包含所有主要类型
5. PHPDoc 处理文档包含所有主要功能
6. 协程文档包含所有主要功能
7. 连接池文档包含详细的配置说明
8. 文档使用中文编写
</verification>

<success_criteria>
- 反射模块文档覆盖了 REFLECT-01 到 REFLECT-03 所有需求
- Swoole 模块文档覆盖了 SWOOLE-01 到 SWOOLE-04 所有需求
- 文档结构清晰，易于导航
- 示例代码完整可运行
- 文档内容与源码实现一致
- 开发者能够根据文档使用反射工具和 Swoole 特性
</success_criteria>

<output>
After completion, create `.planning/phases/04-support-modules-release/04-03-SUMMARY.md`
</output>
