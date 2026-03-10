---
phase: 02-quick-start-concepts
plan: 02
subsystem: documentation
tags: [vitepress, documentation, concepts, dependency-injection, attributes, lifecycle, configuration]

# Dependency graph
requires:
  - phase: 02-01
    provides: 快速入门文档和项目结构说明
provides:
  - 依赖注入概念文档，解释 DI 容器原理和使用方法
  - 属性系统概念文档，说明 PHP 8 属性的使用方式
  - 应用生命周期文档，展示启动和请求处理流程
  - 配置系统文档，说明 config.php 和 container.php 的作用
  - PSR 标准说明，列出框架遵循的所有 PSR 标准
affects: [03-01, 03-02, 03-03]

# Tech tracking
tech-stack:
  added: []
  patterns:
    - 使用 "是什么-为什么-怎么用" 三层结构说明概念
    - 使用 Mermaid 流程图展示生命周期
    - 使用代码示例对比传统方式和框架方式
    - 使用 tip、details、warning 语法增强可读性

key-files:
  created: []
  modified:
    - docs/concepts/dependency-injection.md
    - docs/concepts/attributes.md
    - docs/concepts/application-lifecycle.md
    - docs/concepts/configuration.md

key-decisions:
  - "采用'是什么-为什么-怎么用'三层结构编写概念文档"
  - "使用 Mermaid 流程图展示应用启动和请求处理流程"
  - "将 PSR 标准说明整合到配置文档中"

patterns-established:
  - "概念文档使用中文编写"
  - "每个概念都包含完整可运行的代码示例"
  - "使用对比示例展示传统方式和框架方式的差异"
  - "包含最佳实践建议和常见问题说明"

requirements-completed:
  - CONCEPT-01
  - CONCEPT-02
  - CONCEPT-03
  - CONCEPT-04
  - CONCEPT-05

# Metrics
duration: 35min
completed: 2026-03-03
---

# Plan 02-02: 编写核心概念文档 Summary

**完整的依赖注入、属性系统、应用生命周期和配置系统文档，帮助用户建立框架心智模型**

## Performance

- **Duration:** 35 min
- **Started:** 2026-03-03T06:12:00Z
- **Completed:** 2026-03-03T06:47:00Z
- **Tasks:** 5
- **Files modified:** 4

## Accomplishments

- 创建依赖注入概念文档，详细解释 DI 容器原理和使用方法
- 创建属性系统概念文档，说明 PHP 8 属性的使用方式和框架提供的属性类型
- 创建应用生命周期文档，使用 Mermaid 流程图展示启动和请求处理过程
- 创建配置系统文档，说明 config.php 和 container.php 的作用和区别
- 添加 PSR 标准说明，列出框架遵循的所有 PSR 标准并提供使用示例

## Task Commits

Each task was committed atomically:

1. **Task 1: 编写依赖注入概念文档** - `7919b4d` (docs)
2. **Task 2: 编写属性系统概念文档** - `56cc8f0` (docs)
3. **Task 3: 编写应用生命周期概念文档** - `9bf5e91` (docs)
4. **Task 4: 编写配置系统概念文档** - `e810175` (docs)
5. **Task 5: 整合 PSR 标准说明** - `079f871` (docs)

## Files Created/Modified

- `docs/concepts/dependency-injection.md` - 依赖注入定义、为什么使用、如何使用、高级内容
- `docs/concepts/attributes.md` - PHP 8 Attribute 介绍、框架属性类型、自定义属性、反射关系
- `docs/concepts/application-lifecycle.md` - 应用启动流程、请求处理流程、关键节点、扩展点
- `docs/concepts/configuration.md` - 配置类型、环境变量、配置优先级、PSR 标准集成

## Decisions Made

- 采用"是什么-为什么-怎么用"三层结构编写概念文档，帮助用户建立清晰的认知框架
- 使用 Mermaid 流程图展示应用启动和请求处理过程，使生命周期更直观易懂
- 将 PSR 标准说明整合到配置文档中，作为配置系统的扩展内容
- 所有代码示例都基于实际源码，确保可运行性

## Deviations from Plan

None - plan executed exactly as written.

## Issues Encountered

None.

## User Setup Required

None - no external service configuration required.

## Next Phase Readiness

- 核心概念文档已完成，为 Phase 3（核心模块文档）提供了理论基础
- 用户现在可以理解框架的核心概念和工作原理
- 下一步可以编写具体的模块使用文档（Web、DI、RPC）

---
*Plan: 02-02*
*Completed: 2026-03-03*
