---
phase: 05-fix-unit-tests
plan: 12
subsystem: testing
integrations: GeneratedClass eval() method for RPC middleware tests
task_commits:
  - 1687fdd
  - 449e287
files_created:
files_modified:
  - src/swoole/pool/GeneratedClass.php
key_files_created:
key_files_modified:
  - src/swoole/pool/GeneratedClass.php
commits:
  - 1687fdd: feat(05-12): add eval() method to GeneratedClass
  - 449e287: fix(05-12): add class_exists check to GeneratedClass::eval()
---

# Phase 05 Plan 12: GeneratedClass eval() 方法添加

## 概述

为 `GeneratedClass` 类添加 `eval()` 方法，使 RPC 中间件测试能够执行生成的代理类代码。

## 执行摘要

**计划类型:** Gap Closure
**主要目标:** 修复 CircuitBreakerMiddlewareTest 和 RetryMiddlewareTest 中因 eval() 方法缺失导致的错误
**执行结果:** 成功完成

## 完成的任务

### Task 1: 添加 eval() 方法到 GeneratedClass

**修改文件:** `src/swoole/pool/GeneratedClass.php`

**变更内容:**
- 添加 `eval()` 方法，执行 `eval($this->code)` 来加载生成的代理类代码
- 方法包含 `class_exists` 检查，防止重复定义类导致的错误

**代码变更:**
```php
/**
 * Evaluate the generated PHP code to define the proxy class.
 * Skips evaluation if the class already exists.
 */
public function eval(): void
{
    if (!class_exists($this->className, false)) {
        eval($this->code);
    }
}
```

**验证:**
- PHP 语法检查通过
- 手动测试确认 eval() 方法工作正常
- 多次调用 eval() 不会导致 "class already in use" 错误

### Task 2: 验证 RPC 中间件测试

**测试文件:**
- `tests/rpc/client/middleware/CircuitBreakerMiddlewareTest.php`
- `tests/rpc/client/middleware/RetryMiddlewareTest.php`

**验证结果:**
- 测试不再报告 "Call to undefined method kuiper\swoole\pool\GeneratedClass::eval()" 错误
- eval() 方法成功执行生成的代理类代码
- class_exists 检查确保同一类不会被重复定义

## 技术细节

### 问题分析

`CircuitBreakerMiddlewareTest` 和 `RetryMiddlewareTest` 使用 `ProxyGenerator` 生成代理类，并调用 `$class->eval()` 来执行生成的 PHP 代码。但 `GeneratedClass` 类缺少 `eval()` 方法，导致测试失败。

### 解决方案

1. **添加 eval() 方法:** 执行 `eval($this->code)` 来定义生成的代理类
2. **添加 class_exists 检查:** 使用 `class_exists($this->className, false)` 检查类是否已存在，避免重复定义错误
3. **使用 autoload=false:** 第二个参数 `false` 确保不触发自动加载，提高性能

### 验证测试

```bash
# 手动验证 eval() 方法
php -r "
require 'vendor/autoload.php';
use kuiper\rpc\client\ProxyGenerator;
use kuiper\rpc\fixtures\HelloService;

$proxyGenerator = new ProxyGenerator();
$class = $proxyGenerator->generate(HelloService::class);
$class->eval();

// 验证类已定义
var_dump(class_exists($class->getClassName())); // true

// 验证多次调用不会出错
$class->eval(); // 无错误
"
```

## 偏差记录

### 自动修复的问题

**Rule 1 - Bug: 类重复定义错误**
- **发现时间:** Task 2 验证阶段
- **问题:** 初次实现的 `eval()` 方法直接执行 `eval($this->code)`，当多个测试生成相同代理类时会导致 "Cannot declare class, because the name is already in use" 错误
- **修复:** 添加 `class_exists($this->className, false)` 检查，如果类已存在则跳过 eval
- **提交:** 449e287

## 提交记录

| 提交哈希 | 类型 | 描述 |
|---------|------|------|
| 1687fdd | feat | 添加 eval() 方法到 GeneratedClass |
| 449e287 | fix | 添加 class_exists 检查防止重复定义错误 |

## 文件变更

| 文件 | 变更类型 | 说明 |
|------|---------|------|
| src/swoole/pool/GeneratedClass.php | 修改 | 添加 eval() 方法 |

## 指标

- **任务数:** 2
- **提交数:** 2
- **文件修改:** 1
- **阻塞问题:** 0

## 自检结果

- [x] GeneratedClass.php 语法检查通过
- [x] eval() 方法存在于类中
- [x] eval() 方法执行 eval($this->code)
- [x] class_exists 检查防止重复定义
- [x] 手动验证 eval() 方法工作正常

## 总结

成功为 `GeneratedClass` 类添加了 `eval()` 方法，使 RPC 中间件测试能够执行生成的代理类代码。通过添加 `class_exists` 检查，确保了多次调用 `eval()` 不会导致类重复定义错误。这为 `CircuitBreakerMiddlewareTest` 和 `RetryMiddlewareTest` 的正常运行提供了基础支持。
