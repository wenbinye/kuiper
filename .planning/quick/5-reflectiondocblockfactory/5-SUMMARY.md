---
phase: quick-5
plan: 5
subsystem: reflection
tags: [refactoring, api-change, breaking-change]
dependency_graph:
  requires: []
  provides: [ReflectionDocBlockFactory with public constructor]
  affects: [serializer, reflection tests, documentation]
tech_stack:
  added: []
  patterns: [dependency-injection, explicit-instantiation]
key_files:
  created: []
  modified:
    - src/reflection/ReflectionDocBlockFactory.php
    - src/serializer/Serializer.php
    - tests/reflection/docblock/ReflectionDocBlockFactoryTest.php
    - tests/reflection/ReflectionDocBlockFactoryCacheTest.php
    - tests/integration/reflection/PhpdocProcessingTest.php
    - tests/integration/reflection/IndexTest.php
    - tests/serializer/ClassMetadataFactoryCacheTest.php
    - docs/modules/reflection/index.md
    - docs/modules/reflection/phpdoc-processing.md
    - docs/modules/reflection/testing.md
decisions:
  - 移除单例模式，强制显式依赖注入
  - 移除无限缓存模式，统一使用 LRU 缓存
  - 构造函数参数改为必填，提高 API 明确性
metrics:
  duration: 14 minutes
  tasks_completed: 4
  files_modified: 10
  tests_passing: 49
  completed_date: 2026-03-05
---

# Phase Quick-5 Plan 5: ReflectionDocBlockFactory 重构总结

## 一句话总结

移除 ReflectionDocBlockFactory 的单例模式，改为显式依赖注入：公有构造函数接收两个必填参数（cacheMaxSize 和 UseStatementCache）。

## 变更内容

### 1. ReflectionDocBlockFactory 类重构

**文件**: `src/reflection/ReflectionDocBlockFactory.php`

- 移除静态属性 `$instance`
- 移除静态方法 `getInstance()` 和 `createInstance()`
- 构造函数从 `private` 改为 `public`，参数改为必填
- 移除 `$infiniteCache` 属性和无限缓存模式
- 移除 `setCacheMaxSize()` 方法（缓存大小现在不可变）
- 简化 `getCached()` 方法，仅使用 LRU 缓存
- 简化 `clearCache()` 和 `getCacheStats()` 方法

**新构造函数签名**:
```php
public function __construct(
    private readonly int $cacheMaxSize,
    private readonly UseStatementCache $useStatementCache,
)
```

### 2. Serializer.php 调用方更新

**文件**: `src/serializer/Serializer.php`

- 添加 `UseStatementCache` 导入
- 将 `ReflectionDocBlockFactory::getInstance()` 替换为 `new ReflectionDocBlockFactory(1000, new UseStatementCache())`

### 3. 测试文件更新

更新的测试文件：
- `tests/reflection/docblock/ReflectionDocBlockFactoryTest.php`
- `tests/reflection/ReflectionDocBlockFactoryCacheTest.php`
- `tests/integration/reflection/PhpdocProcessingTest.php`
- `tests/integration/reflection/IndexTest.php`
- `tests/serializer/ClassMetadataFactoryCacheTest.php`

主要变更：
- 添加 `UseStatementCache` 导入
- 替换所有 `getInstance()` 和 `createInstance()` 调用
- 移除单例和无限缓存相关测试
- 更新 setUp 方法使用显式实例化

### 4. 文档更新

更新的文档文件：
- `docs/modules/reflection/index.md`
- `docs/modules/reflection/phpdoc-processing.md`
- `docs/modules/reflection/testing.md`

主要变更：
- 所有代码示例使用 `new ReflectionDocBlockFactory(size, new UseStatementCache())`
- 添加必要的 import 语句
- 移除无限缓存模式文档
- 移除 `setCacheMaxSize()` 文档
- 更新最佳实践部分

## 偏离计划的变更

无偏离 - 计划完全按预期执行。

## 验证结果

- 所有 49 个相关测试通过
- 代码风格检查通过（PHP-CS-Fixer）
- 文档中无 getInstance/createInstance 残留调用

## 提交记录

| Commit | 说明 |
|--------|------|
| `3e90557` | refactor(quick-5): remove singleton pattern from ReflectionDocBlockFactory |
| `20a2d52` | feat(quick-5): update Serializer to use new ReflectionDocBlockFactory |
| `2c75195` | test(quick-5): update tests for new ReflectionDocBlockFactory API |
| `d7964fb` | docs(quick-5): update documentation for new ReflectionDocBlockFactory API |

## 后续建议

无 - 任务完成。
