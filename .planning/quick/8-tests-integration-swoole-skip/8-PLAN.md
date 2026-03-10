---
phase: quick-8
plan: 1
type: execute
wave: 1
depends_on: []
files_modified:
  - tests/integration/swoole/ConnectionPoolTest.php
  - tests/integration/swoole/InstallationTest.php
  - tests/integration/swoole/CoroutineTest.php
  - tests/integration/swoole/IndexTest.php
autonomous: true
requirements: []
must_haves:
  truths:
    - "测试按环境分组，每个测试文件有明确的环境需求标注"
    - "当测试环境不满足时，测试被正确跳过而不是失败"
  artifacts:
    - path: "tests/integration/swoole/ConnectionPoolTest.php"
      provides: "连接池测试，需要 Swoole 扩展"
      min_lines: 480
    - path: "tests/integration/swoole/InstallationTest.php"
      provides: "安装检测测试，需要 Swoole 扩展"
      min_lines: 230
    - path: "tests/integration/swoole/CoroutineTest.php"
      provides: "协程测试，需要 Swoole 扩展"
      min_lines: 305
    - path: "tests/integration/swoole/IndexTest.php"
      provides: "索引测试，需要 Swoole 扩展"
      min_lines: 260
---

<objective>
将 tests/integration/swoole 目录下的测试按测试环境分组，并添加环境检测跳过机制。

Purpose: 测试需要根据运行环境正确跳过，当 Swoole 扩展未安装时不应失败
Output: 4 个测试文件添加 @requires 注解和 setUp 运行时检测
</objective>

<context>
参考现有测试模式：
- tests/swoole/SwooleHelperTest.php 使用 @requires extension swoole + setUp() 中 markTestSkipped()
- tests/swoole/CoroutineTest.php 使用 @requires extension swoole
</context>

<tasks>

<task type="auto">
  <name>Task 1: 更新 ConnectionPoolTest.php 添加 Swoole 环境检测</name>
  <files>tests/integration/swoole/ConnectionPoolTest.php</files>
  <action>
    1. 在类 docblock 中添加 `@requires extension swoole`
    2. 在 setUp() 方法中添加运行时检测：
       ```php
       if (!extension_loaded('swoole')) {
           $this->markTestSkipped('Swoole extension is not loaded');
       }
       ```
    3. 移除测试方法中不需要的运行时检测（因为类级别已处理）
  </action>
  <verify>
    <automated>./vendor/bin/phpunit --filter ConnectionPoolTest tests/integration/swoole/ 2>&1 | head -20</automated>
  </verify>
  <done>ConnectionPoolTest 添加 @requires 注解和运行时检测</done>
</task>

<task type="auto">
  <name>Task 2: 更新 InstallationTest.php 添加 Swoole 环境检测</name>
  <files>tests/integration/swoole/InstallationTest.php</files>
  <action>
    1. 在类 docblock 中添加 `@requires extension swoole`
    2. 在 setUp() 方法中添加运行时检测（如果还没有）
    3. 简化测试方法中的条件检测，使用 markTestSkipped() 替代条件分支
  </action>
  <verify>
    <automated>./vendor/bin/phpunit --filter InstallationTest tests/integration/swoole/ 2>&1 | head -20</automated>
  </verify>
  <done>InstallationTest 添加 @requires 注解和运行时检测</done>
</task>

<task type="auto">
  <name>Task 3: 更新 CoroutineTest.php 添加 Swoole 环境检测</name>
  <files>tests/integration/swoole/CoroutineTest.php</files>
  <action>
    1. 在类 docblock 中添加 `@requires extension swoole`
    2. 在 setUp() 方法中添加运行时检测
    3. 确保所有测试方法在 Swoole 可用时执行
  </action>
  <verify>
    <automated>./vendor/bin/phpunit --filter CoroutineTest tests/integration/swoole/ 2>&1 | head -20</automated>
  </verify>
  <done>CoroutineTest 添加 @requires 注解和运行时检测</done>
</task>

<task type="auto">
  <name>Task 4: 更新 IndexTest.php 添加 Swoole 环境检测</name>
  <files>tests/integration/swoole/IndexTest.php</files>
  <action>
    1. 在类 docblock 中添加 `@requires extension swoole`
    2. 在 setUp() 方法中添加运行时检测
    3. 简化测试方法中的条件检测
  </action>
  <verify>
    <automated>./vendor/bin/phpunit --filter IndexTest tests/integration/swoole/ 2>&1 | head -20</automated>
  </verify>
  <done>IndexTest 添加 @requires 注解和运行时检测</done>
</task>

</tasks>

<verification>
运行测试验证：
- Swoole 扩展未安装时，所有测试被跳过
- Swoole 扩展已安装时，测试正常执行
</verification>

<success_criteria>
- 4 个测试文件都添加了 @requires extension swoole 注解
- 4 个测试文件都在 setUp() 中添加了运行时检测
- 测试结果符合预期（跳过或通过）
</success_criteria>

<output>
After completion, create summary at .planning/quick/8-tests-integration-swoole-skip/8-SUMMARY.md
</output>
