---
phase: 04-support-modules-release
plan: 01
type: execute
wave: 1
depends_on: []
files_modified:
  - docs/modules/cache/index.md
  - docs/modules/cache/configuration.md
  - docs/modules/cache/psr-implementation.md
  - docs/modules/cache/cache-drivers.md
  - docs/modules/cache/multi-level-cache.md
  - docs/modules/cache/testing.md
autonomous: true
requirements:
  - CACHE-01
  - CACHE-02
  - CACHE-03
  - CACHE-04
  - CACHE-05
  - CACHE-06

must_haves:
  truths:
    - "开发者可以查看缓存模块文档了解配置方法"
    - "开发者可以查看缓存模块文档了解 PSR-6/PSR-16 接口使用"
    - "开发者可以查看缓存模块文档了解缓存驱动选择"
    - "开发者可以查看缓存模块文档了解多级缓存实现"
    - "开发者可以查看缓存模块文档了解 Redis 集成"
    - "开发者可以查看缓存模块文档了解测试方法"
  artifacts:
    - path: "docs/modules/cache/index.md"
      provides: "缓存模块概述文档"
      min_lines: 100
    - path: "docs/modules/cache/configuration.md"
      provides: "缓存配置指南"
      min_lines: 200
    - path: "docs/modules/cache/psr-implementation.md"
      provides: "PSR-6/PSR-16 实现文档"
      min_lines: 250
    - path: "docs/modules/cache/cache-drivers.md"
      provides: "缓存驱动文档"
      min_lines: 300
    - path: "docs/modules/cache/multi-level-cache.md"
      provides: "多级缓存文档"
      min_lines: 200
    - path: "docs/modules/cache/testing.md"
      provides: "缓存模块测试用例"
      min_lines: 150
  key_links:
    - from: "docs/modules/cache/psr-implementation.md"
      to: "src/cache/stash/CacheItemPool.php"
      via: "PSR-6 缓存池引用"
      pattern: "CacheItemPool"
    - from: "docs/modules/cache/cache-drivers.md"
      to: "src/cache/stash/driver/"
      via: "缓存驱动引用"
      pattern: "Driver"
    - from: "docs/modules/cache/multi-level-cache.md"
      to: "src/cache/ChainedCache.php"
      via: "多级缓存引用"
      pattern: "ChainedCache"
---

<objective>
为 Kuiper 框架的缓存模块编写完整的使用文档，涵盖缓存配置、PSR-6/PSR-16 实现、缓存驱动、多级缓存和测试。

目的：让开发者能够快速掌握缓存系统的使用方法，构建高性能的应用。

输出：6 个缓存模块文档文件，包含概述、配置、PSR 实现、缓存驱动、多级缓存和测试。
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
@src/cache/CacheConfiguration.php
@src/cache/stash/CacheItemPool.php
@src/cache/SimpleCache.php
@src/cache/ArrayCache.php
@src/cache/ChainedCache.php
@src/cache/RedisFactory.php
@src/cache/stash/driver/

# 文档模式参考
@src/logger/README.md

# VitePress 配置
@docs/.vitepress/config.ts
</context>

<tasks>

<task type="auto">
  <name>Task 1: 创建缓存模块概述和配置文档</name>
  <files>docs/modules/cache/index.md, docs/modules/cache/configuration.md</files>
  <action>
创建缓存模块概述文档 (docs/modules/cache/index.md) 和配置文档 (docs/modules/cache/configuration.md)。

**概述文档 (index.md) 应包含：**
1. 模块简介：基于 PSR-6/PSR-16 标准的缓存系统
2. 特性列表：多级缓存、Redis 支持、内存缓存、文件缓存、Swoole Table
3. 架构设计：缓存池、缓存项、缓存驱动的架构
4. 快速开始：最简单的缓存使用示例
5. 文档导航：各子文档的链接

**配置文档 (configuration.md) 应包含：**
1. 配置文件结构：src/config.php 中的缓存配置
2. CacheConfiguration：缓存配置类
3. 环境变量：缓存相关的环境变量
4. 缓存命名空间：不同模块的缓存隔离
5. TTL 配置：默认和自定义 TTL 设置
6. 缓存前缀：避免缓存键冲突
7. 完整示例：完整的缓存配置文件

**参考 src/cache/CacheConfiguration.php**

展示实际的缓存配置示例。
  </action>
  <verify>
    <automated>ls -la docs/modules/cache/ | grep -E "index.md|configuration.md"</automated>
    <automated>grep -c "PSR-6" docs/modules/cache/index.md | head -1</automated>
    <automated>grep -c "CacheConfiguration" docs/modules/cache/configuration.md | head -1</automated>
  </verify>
  <done>
    - docs/modules/cache/index.md 存在且包含模块概述
    - docs/modules/cache/configuration.md 包含缓存配置说明
    - 示例展示实际配置用法
  </done>
</task>

<task type="auto">
  <name>Task 2: 创建 PSR 实现文档</name>
  <files>docs/modules/cache/psr-implementation.md</files>
  <action>
创建 PSR-6/PSR-16 实现文档 (docs/modules/cache/psr-implementation.md)。

**PSR 实现文档应包含：**
1. PSR-6 缓存池接口：CacheItemPoolInterface 的实现
2. PSR-16 简单缓存接口：CacheInterface 的实现
3. CacheItem：缓存项的使用方法
4. 基本操作：get、set、delete、clear 等操作
5. 批量操作：getMultiple、setMultiple、deleteMultiple
6. 缓存命中和未命中：isHit() 的使用
7. TTL 和过期时间：expiresAfter、expiresAt 的使用
8. 完整示例：PSR-6 和 PSR-16 的使用示例

**参考 src/cache/stash/CacheItemPool.php 和 src/cache/SimpleCache.php**

展示 PSR 标准的实际使用场景。
  </action>
  <verify>
    <automated>grep -c "CacheItemPoolInterface" docs/modules/cache/psr-implementation.md | head -1</automated>
    <automated>grep -c "CacheInterface" docs/modules/cache/psr-implementation.md | head -1</automated>
    <automated>grep -c "expiresAfter" docs/modules/cache/psr-implementation.md | head -1</automated>
  </verify>
  <done>
    - PSR-6 和 PSR-16 接口都有详细说明
    - 包含完整的使用示例
    - TTL 和过期时间有详细说明
  </done>
</task>

<task type="auto">
  <name>Task 3: 创建缓存驱动文档</name>
  <files>docs/modules/cache/cache-drivers.md</files>
  <action>
创建缓存驱动文档 (docs/modules/cache/cache-drivers.md)。

**缓存驱动文档应包含：**
1. 驱动概述：缓存驱动的作用和接口
2. ArrayCache：内存缓存（Ephemeral）
3. FileDriver：文件缓存
4. RedisDriver：Redis 缓存
5. SwooleTableCache：Swoole Table 缓存
6. Composite：复合驱动
7. 驱动选择：不同场景的驱动选择建议
8. 驱动配置：各种驱动的配置参数
9. 性能对比：不同驱动的性能特点
10. 完整示例：各种驱动的配置和使用示例

**参考 src/cache/stash/driver/ 目录**

展示不同缓存驱动的实际使用场景和性能考虑。
  </action>
  <verify>
    <automated>grep -c "ArrayCache" docs/modules/cache/cache-drivers.md | head -1</automated>
    <automated>grep -c "RedisDriver" docs/modules/cache/cache-drivers.md | head -1</automated>
    <automated>grep -c "SwooleTableCache" docs/modules/cache/cache-drivers.md | head -1</automated>
  </verify>
  <done>
    - 所有缓存驱动都有详细说明
    - 包含驱动选择建议
    - 性能对比清晰明确
  </done>
</task>

<task type="auto">
  <name>Task 4: 创建多级缓存和测试文档</name>
  <files>docs/modules/cache/multi-level-cache.md, docs/modules/cache/testing.md</files>
  <action>
创建多级缓存文档 (docs/modules/cache/multi-level-cache.md) 和测试文档 (docs/modules/cache/testing.md)。

**多级缓存文档应包含：**
1. 多级缓存概述：多级缓存的作用和优势
2. ChainedCache：链式缓存的实现
3. 缓存层级：L1、L2、L3 缓存层级
4. 缓存穿透：避免缓存穿透的策略
5. 缓存击穿：避免缓存击穿的策略
6. 缓存雪崩：避免缓存雪崩的策略
7. 缓存预热：系统启动时的缓存预热
8. 缓存更新：缓存更新的策略
9. 完整示例：多级缓存的配置和使用

**测试文档应包含：**
1. 单元测试：测试缓存操作
2. 集成测试：测试缓存驱动
3. Mock 缓存：使用 Mock 对象测试
4. 缓存命中率测试：测试缓存效率
5. 并发测试：测试缓存的并发安全性
6. 测试最佳实践：缓存测试的推荐方法
7. 完整示例：缓存服务的完整测试用例

**参考 src/cache/ChainedCache.php 和 tests/cache/**

展示多级缓存的实际应用和测试方法。
  </action>
  <verify>
    <automated>grep -c "ChainedCache" docs/modules/cache/multi-level-cache.md | head -1</automated>
    <automated>grep -c "缓存穿透" docs/modules/cache/multi-level-cache.md | head -1</automated>
    <automated>grep -c "PHPUnit" docs/modules/cache/testing.md | head -1</automated>
  </verify>
  <done>
    - 多级缓存文档包含所有缓存策略
    - 测试文档包含完整的测试示例
    - 示例展示实际应用场景
  </done>
</task>

</tasks>

<verification>
1. 所有文档文件存在于 docs/modules/cache/ 目录
2. 每个文档遵循 src/logger/README.md 的结构模式
3. 所有代码示例包含 declare(strict_types=1) 和必要的 use 语句
4. 配置文档包含完整的配置示例
5. PSR 实现文档包含 PSR-6 和 PSR-16 的使用
6. 缓存驱动文档包含所有驱动类型
7. 多级缓存文档包含缓存策略说明
8. 文档使用中文编写
</verification>

<success_criteria>
- 缓存模块文档覆盖了 CACHE-01 到 CACHE-06 所有需求
- 文档结构清晰，易于导航
- 示例代码完整可运行
- 文档内容与源码实现一致
- 开发者能够根据文档配置和使用缓存系统
</success_criteria>

<output>
After completion, create `.planning/phases/04-support-modules-release/04-01-SUMMARY.md`
</output>
