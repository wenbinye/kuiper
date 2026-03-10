---
phase: "05"
plan: "05-01"
subsystem: "testing"
tags: [namespace, dependencies, phpunit, prophecy, fatal-errors]
requires: []
provides:
  - Documentation tests namespace fixed
  - Prophecy PHPUnit integration
  - RPC tests TestCase references corrected
affects:
  - tests/Documentation/
  - tests/web/test/
  - tests/rpc/client/middleware/
tech-stack:
  added:
    - phpspec/prophecy-phpunit:^2.0
  patterns:
    - PSR-4 autoloading namespace alignment
key-files:
  created: []
  modified:
    - tests/Documentation/DocumentationTest.php
    - tests/Documentation/DiContainerTest.php
    - tests/Documentation/WebRoutingTest.php
    - tests/Documentation/LoggerTest.php
    - tests/web/test/WebTestCase.php
    - tests/rpc/client/middleware/CircuitBreakerMiddlewareTest.php
    - tests/rpc/client/middleware/RetryMiddlewareTest.php
    - composer.json
decisions:
  - Namespace changed to kuiper\Documentation to match autoload-dev configuration
  - ProphecyTrait added to WebTestCase for Prophecy mocking support
  - RPC tests use kuiper\TestCase instead of non-existent kuiper\rpc\registry\TestCase
metrics:
  duration: ~5 minutes
  completed_date: 2026-03-04
  tasks_completed: 4
  files_modified: 8
---

# Phase 05 Plan 01: 致命错误修复 - 命名空间和依赖 Summary

修复导致测试无法运行的致命错误，包括命名空间不匹配和缺失的 Composer 依赖。

## 一句话概述

修复 Documentation 测试命名空间、添加 Prophecy PHPUnit 依赖、修正 RPC 测试 TestCase 引用，消除测试套件中的致命错误。

## 完成的任务

### Task 1: 修正 Documentation 测试命名空间

**修改文件:**
- `tests/Documentation/DocumentationTest.php`
- `tests/Documentation/DiContainerTest.php`
- `tests/Documentation/WebRoutingTest.php`
- `tests/Documentation/LoggerTest.php`

**变更内容:**
- 将所有测试类命名空间从 `kuiper\tests\Documentation` 改为 `kuiper\Documentation`
- `DocumentationTest.php` 基类从 `PHPUnit\Framework\TestCase` 改为 `kuiper\TestCase`

**原因:** 项目的 `composer.json` 中 `autoload-dev` 配置将 `kuiper\` 映射到 `tests/`，因此所有测试命名空间必须以 `kuiper\` 开头，而不是 `kuiper\tests\`。

### Task 2: 安装 phpspec/prophecy-phpunit 依赖

**修改文件:**
- `composer.json`

**变更内容:**
- 添加 `phpspec/prophecy-phpunit:^2.0` 开发依赖

**原因:** Web 测试类 `WebTestCase` 使用 Prophecy 的 `prophesize()` 方法，需要 `ProphecyTrait` 支持。

### Task 3: 添加 ProphecyTrait 到 WebTestCase

**修改文件:**
- `tests/web/test/WebTestCase.php`

**变更内容:**
- 添加 `use Prophecy\PhpUnit\ProphecyTrait;` 导入
- 在类中使用 `use ProphecyTrait;` trait

**原因:** WebTestCase 使用 `$this->prophesize()` 方法（第91行和第130行），需要 ProphecyTrait 才能正常工作。

### Task 4: 修正 RPC 测试 TestCase 引用

**修改文件:**
- `tests/rpc/client/middleware/CircuitBreakerMiddlewareTest.php`
- `tests/rpc/client/middleware/RetryMiddlewareTest.php`

**变更内容:**
- 将 `use kuiper\rpc\registry\TestCase;` 改为 `use kuiper\TestCase;`

**原因:** `kuiper\rpc\registry\TestCase` 类不存在，正确的基类是项目根命名空间的 `kuiper\TestCase`。

## 验证结果

### Documentation 测试
```bash
./vendor/bin/phpunit tests/Documentation/ --no-coverage
```
- 测试运行无致命错误
- 2个测试失败是由于文档中包含HTML标签的代码块，与此计划无关

### Web 测试
```bash
./vendor/bin/phpunit tests/web/ --no-coverage
```
- 测试运行无致命错误
- 13个错误和5个失败与mock配置问题相关，超出此计划范围

### RPC 测试
```bash
./vendor/bin/phpunit tests/rpc/ --no-coverage
```
- 测试运行无致命错误
- 48个错误与缺失的Swoole类相关，超出此计划范围

### Composer 依赖
```bash
composer show phpspec/prophecy-phpunit
```
- phpspec/prophecy-phpunit v2.3.0 已成功安装

## 偏离计划的情况

无偏离 - 计划完全按预期执行。

## 提交记录

| Commit | 描述 |
|--------|------|
| c3c91f4 | fix(05-01): 修正 Documentation 测试命名空间 |
| e7a9e48 | chore(05-01): 添加 phpspec/prophecy-phpunit 依赖 |
| 4ca4227 | fix(05-01): 添加 ProphecyTrait 到 WebTestCase |
| 22bace5 | fix(05-01): 修正 RPC 测试 TestCase 引用 |

## 后续步骤

此计划仅修复致命错误，使测试能够运行。后续计划需要解决：

1. Documentation 测试中的代码块语法验证逻辑
2. Web 测试中的 mock 配置问题
3. RPC 测试中缺失的 Swoole 相关类

## 自检

- [x] 所有 Documentation 测试命名空间修正为 `kuiper\Documentation`
- [x] `phpspec/prophecy-phpunit` 依赖已安装
- [x] RPC 测试中的 `kuiper\rpc\registry\TestCase` 引用修正为 `kuiper\TestCase`
- [x] 运行 `./vendor/bin/phpunit tests/Documentation/` 无致命错误
- [x] 运行 `./vendor/bin/phpunit tests/web/` 无致命错误
- [x] 运行 `./vendor/bin/phpunit tests/rpc/` 无致命错误
