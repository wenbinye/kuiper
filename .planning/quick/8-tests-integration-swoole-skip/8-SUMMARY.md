# Quick Task 8: tests/integration/swoole 测试按环境分组

## 概述

将 `tests/integration/swoole` 目录下的测试按三种测试环境分组，并添加环境检测跳过机制。

## 完成的工作

### 1. 创建子目录结构

- `tests/integration/swoole/without-swoole/` - 不需要 Swoole 扩展（常规 PHP 环境）
- `tests/integration/swoole/coroutine-disabled/` - 需要 Swoole 扩展，协程禁用
- `tests/integration/swoole/coroutine-enabled/` - 需要 Swoole 扩展 + 协程启用

### 2. 测试文件分组

| 测试文件 | 分组 | 环境要求 |
|----------|------|----------|
| ConnectionPoolTest.php | coroutine-disabled | Swoole 已安装，协程禁用 |
| InstallationTest.php | coroutine-disabled | Swoole 已安装，协程禁用 |
| IndexTest.php | coroutine-disabled | Swoole 已安装，协程禁用 |
| CoroutineTest.php | coroutine-enabled | Swoole + 协程启用 |
| ConnectionPoolTest.php (协程版) | coroutine-enabled | Swoole + 协程启用 |

### 3. 环境检测机制

每个测试文件都添加了：

1. **@requires 注解**: PHPUnit 会在测试运行前检查
   ```php
   /**
    * @requires extension swoole
    */
   ```

2. **setUp() 运行时检测**: 双重保障
   ```php
   protected function setUp(): void
   {
       if (!extension_loaded('swoole')) {
           $this->markTestSkipped('Swoole extension is not loaded');
       }
       // coroutine-disabled 分组：协程环境下应跳过
       if (Coroutine::isEnabled()) {
           $this->markTestSkipped('Tests require non-coroutine environment');
       }
       // coroutine-enabled 分组：非协程环境下应跳过
       if (!Coroutine::isEnabled()) {
           $this->markTestSkipped('Tests require coroutine environment');
       }
   }
   ```

## 测试分组说明

### without-swoole 分组
- 不需要 Swoole 扩展
- 常规 PHP 环境测试
- 当前为空（用于存放不需要 Swoole 的测试）

### coroutine-disabled 分组
- 需要 Swoole 扩展已安装
- 协程环境禁用（非协程模式）
- 包含: ConnectionPoolTest, InstallationTest, IndexTest

### coroutine-enabled 分组
- 需要 Swoole 扩展 + 协程启用
- 包含: CoroutineTest, ConnectionPoolTest (协程版)

## 验证

所有 PHP 文件语法检查通过：
- tests/integration/swoole/coroutine-disabled/ConnectionPoolTest.php ✓
- tests/integration/swoole/coroutine-disabled/InstallationTest.php ✓
- tests/integration/swoole/coroutine-disabled/IndexTest.php ✓
- tests/integration/swoole/coroutine-enabled/CoroutineTest.php ✓
- tests/integration/swoole/coroutine-enabled/ConnectionPoolTest.php ✓

## 后续使用

运行特定分组的测试：
```bash
# 运行 without-swoole 分组测试（当前为空）
./vendor/bin/phpunit tests/integration/swoole/without-swoole/

# 运行 coroutine-disabled 分组测试
./vendor/bin/phpunit tests/integration/swoole/coroutine-disabled/

# 运行 coroutine-enabled 分组测试
./vendor/bin/phpunit tests/integration/swoole/coroutine-enabled/

# 运行所有 swoole 集成测试
./vendor/bin/phpunit tests/integration/swoole/
```

当环境不满足时，测试会被正确跳过（SKIPPED），而不是失败（FAILED）。
