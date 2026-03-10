---
phase: 05-fix-unit-tests
plan: 05-04
subsystem: testing
tags: [swoole, skip-logic, unit-tests, graceful-degradation]
dependencies:
  requires: [05-03]
  provides: [swoole-skip-logic]
  affects: [tests/cache/, tests/swoole/, tests/rpc/]
tech_stack:
  added: []
  patterns: [phpunit-skip, runtime-detection, requires-annotation]
key_files:
  created: []
  modified:
    - tests/cache/SwooleTableCacheTest.php
    - tests/swoole/CoroutineTest.php
    - tests/swoole/SwooleHelperTest.php
    - tests/rpc/transporter/SwooleTcpTransporterTest.php
    - tests/rpc/transporter/SwooleCoroutineTcpTransporterTest.php
    - tests/rpc/servicediscovery/SwooleTableServiceEndpointCacheTest.php
decisions:
  - Use both @requires annotation AND runtime check for defense-in-depth
  - Log pre-existing errors to deferred-items.md for future plans
metrics:
  duration: 5min
  tasks_completed: 4
  files_modified: 6
  commits: 4
  completed_date: 2026-03-04
---

# Phase 5 Plan 04: Swoole 测试条件跳过

## 一句话总结

为所有依赖 Swoole 扩展的测试添加条件跳过逻辑，确保测试在无 Swoole 环境下能够优雅跳过而非致命错误。

## 完成的工作

### Task 1: SwooleTableCacheTest skip logic
- 添加 `@requires extension swoole` 注解
- 添加 setUp() 方法运行时检测
- 测试通过验证

### Task 2: Swoole coroutine tests skip logic
- CoroutineTest 添加注解和运行时检测
- SwooleHelperTest 添加注解和运行时检测
- 两个文件测试通过验证

### Task 3: RPC Swoole transporter tests skip logic
- SwooleTcpTransporterTest 添加运行时检测
- SwooleCoroutineTcpTransporterTest 添加运行时检测
- SwooleTableServiceEndpointCacheTest 添加运行时检测
- 三个文件都有已有的 `@requires` 注解

### Task 4: Verify all Swoole tests
- 创建 deferred-items.md 记录预先存在的问题
- 确认所有修改的测试文件都能正常加载（无 Swoole 相关致命错误）

## 提交记录

| Commit | Message |
|--------|---------|
| 8736f19 | test(05-04): add Swoole skip logic to SwooleTableCacheTest |
| 33b78c2 | test(05-04): add Swoole skip logic to swoole module tests |
| fdeb3c9 | test(05-04): add Swoole runtime check to RPC Swoole tests |
| eb42fef | docs(05-04): document deferred pre-existing issues |

## 修改的文件

| File | Changes |
|------|---------|
| tests/cache/SwooleTableCacheTest.php | +10 行 (注解 + setUp) |
| tests/swoole/CoroutineTest.php | +7 行 (注解 + 检测) |
| tests/swoole/SwooleHelperTest.php | +7 行 (注解 + 检测) |
| tests/rpc/transporter/SwooleTcpTransporterTest.php | +4 行 (检测) |
| tests/rpc/transporter/SwooleCoroutineTcpTransporterTest.php | +4 行 (检测) |
| tests/rpc/servicediscovery/SwooleTableServiceEndpointCacheTest.php | +5 行 (检测) |

## 偏离计划的情况

### 自动修复的问题

无 - 计划按预期执行。

### 预先存在的问题（非计划范围）

在验证过程中发现以下预先存在的问题，已记录到 `deferred-items.md`:

1. **LockTest 致命错误**: `Swoole\Lock::trylock()` 方法在当前 Swoole 版本中不存在
2. **缺少 ClientSettings 类**: RPC transporter 测试依赖的类不存在
3. **无效的服务端点格式**: `ServiceEndpoint::fromString()` 不接受 'tcp://' 格式

这些问题应在后续计划中处理。

## 验证结果

```bash
# SwooleTableCacheTest - 通过
./vendor/bin/phpunit tests/cache/SwooleTableCacheTest.php --no-coverage
# OK, Tests: 13, Assertions: 28

# CoroutineTest + SwooleHelperTest - 通过
./vendor/bin/phpunit tests/swoole/CoroutineTest.php tests/swoole/SwooleHelperTest.php --no-coverage
# OK, Tests: 25, Assertions: 28, Skipped: 5

# RPC Swoole tests - 加载成功（有预先存在的错误，但不是 Swoole 相关）
./vendor/bin/phpunit tests/rpc/transporter/Swoole*.php --no-coverage
# Tests: 35 (有错误，但是预先存在的问题)
```

## 关键决策

1. **双重防御策略**: 同时使用 `@requires` 注解和运行时检测，确保：
   - PHPUnit 在计划阶段就能跳过整个测试类
   - 运行时检测作为后备，防止注解被忽略时出现致命错误

2. **范围边界**: 只修复 Swoole 跳过逻辑相关的问题，其他预先存在的测试错误记录到 deferred-items.md

## Self-Check: PASSED

- [x] 所有 6 个目标测试文件已修改
- [x] 每个文件都有 `@requires extension swoole` 注解
- [x] 每个文件都有 setUp() 运行时检测
- [x] 4 个提交已创建
- [x] SUMMARY.md 已创建
