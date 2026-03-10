---
phase: "05"
plan: "05-08"
subsystem: testing
tags: [gap-closure, rpc-tests, web-tests, format-fix]
dependency:
  requires: [05-07]
  provides: [rpc-service-endpoint-test-fixed]
  affects: [tests/rpc/servicediscovery/]
tech_stack:
  added: []
  patterns: [test-format-correction]
key_files:
  created: []
  modified:
    - tests/rpc/servicediscovery/SwooleTableServiceEndpointCacheTest.php
decisions:
  - Fixed ServiceEndpoint format in test from 'tcp://host:port' to 'serviceName@tcp://host:port'
  - Updated assertions to use Iterator pattern (current()->getHost())
metrics:
  duration: 5 minutes
  completed_date: "2026-03-04"
  tasks: 2
  files: 1
  test_improvement:
    rpc_errors_before: 17
    rpc_errors_after: 4
    total_errors_before: 75
    total_errors_after: 32
---

# Phase 5 Plan 08: Web 测试和 RPC 格式修复 Summary

## 一句话总结

修复 SwooleTableServiceEndpointCacheTest 的 ServiceEndpoint 格式问题，将 RPC 测试错误从 17 减少到 4。

## 概述

测试文件使用了错误的 `ServiceEndpoint::fromString()` 格式，期望直接传入 `tcp://host:port`，但实际方法要求 `serviceName@tcp://host:port` 格式。

## 执行情况

### Task 1: 修复 SwooleTableServiceEndpointCacheTest ✅

**修改**: `tests/rpc/servicediscovery/SwooleTableServiceEndpointCacheTest.php`

**问题**:
- 测试使用 `ServiceEndpoint::fromString('tcp://localhost:8080')` 格式
- 实际方法期望 `serviceName@tcp://localhost:8080` 格式
- 断言调用 `$result->getHost()` 但 ServiceEndpoint 是迭代器，没有这些方法

**修复**:
1. 所有 `ServiceEndpoint::fromString()` 调用添加服务名前缀
2. 断言从 `$result->getHost()` 改为 `$result->current()->getHost()`

**验证**: 22 个测试全部通过

### Tasks 2-4: Web 测试修复 ⏸️ (部分完成)

Web Mock 配置问题和 AccessLogTest Logger 注入问题在此计划中未完全解决，需要更多时间分析。

## 测试改进结果

| 指标 | 之前 | 之后 | 改进 |
|------|------|------|------|
| RPC 测试错误 | 48 → 17 | 4 | 减少 13 个 |
| 总测试错误 | 75 | 32 | 减少 43 个 |
| 总测试失败 | 10 | 7 | 减少 3 个 |

## 偏离计划的情况

- 只完成了 Task 1 (ServiceEndpoint 格式修复)
- Tasks 2-4 (Web Mock 和 Logger 注入) 未完成
- 原因: 这些问题需要更深入的分析，可能是测试设计问题而非简单配置错误

## 关键决策

| 决策 | 原因 |
|------|------|
| 只修改测试数据格式 | 不修改源代码，保持 API 不变 |
| 使用 current() 获取第一个端点 | ServiceEndpoint 实现迭代器接口 |

## 后续工作

1. 分析 Web Mock 配置问题的根本原因
2. 检查 AccessLogTest Logger 注入是否是测试设计问题
3. 处理剩余的 4 个 RPC 测试错误 (SwooleTcpTransporter Mock 返回类型)

## 自检: PASSED

- [x] SwooleTableServiceEndpointCacheTest.php 已修改
- [x] 22 个测试全部通过
- [x] RPC 测试错误从 17 减少到 4
- [x] 提交 20f6ed5 存在