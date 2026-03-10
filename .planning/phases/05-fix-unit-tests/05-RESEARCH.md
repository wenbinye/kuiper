# Phase 5: 修复所有单元测试 - Research

**Researched:** 2026-03-04
**Domain:** PHPUnit 11 测试修复，PHP 8.2 兼容性，Swoole 扩展测试
**Confidence:** HIGH

## Summary

本阶段需要修复 Kuiper 框架的所有单元测试，确保测试套件能够完整运行。当前测试套件存在多个严重问题：致命错误（类加载失败）、测试错误（缺失依赖、命名空间错误）和断言失败。研究表明，问题主要集中在以下几个方面：

1. **命名空间不一致**：部分测试文件使用 `tests\kuiper\` 而非 `kuiper\` 命名空间
2. **缺失 Composer 依赖**：`phpspec/prophecy-phpunit` 未安装
3. **源代码中的调试代码**：ComponentScanner 中存在 `print_r` 调试语句
4. **Swoole 测试条件跳过**：需要正确检测 Swoole 环境并跳过不兼容测试
5. **PHPUnit 11 兼容性**：部分断言需要更新

**Primary recommendation:** 按优先级分波修复：先修复致命错误（命名空间、依赖），再修复运行时错误，最后处理断言失败。

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- 按严重程度优先：先修复致命错误（类加载），再处理断言失败
- 确保测试套件能够完整运行后再逐个修复失败用例
- 缺失的测试依赖通过 composer 安装（如 phpspec/prophecy-phpunit）
- Swoole 协程相关依赖在测试中条件跳过
- 检测 Swoole 环境和版本
- 不满足条件时使用 `markTestSkipped()` 自动跳过
- 不强制要求安装特定版本 Swoole
- 全部修复 PHPUnit 废弃警告，更新代码以符合 PHPUnit 11 最新 API
- 共 17 个废弃警告需要处理
- 允许修改源代码：如果测试失败是因为源代码 bug，可以修复源代码
- 优先保证测试的正确性
- 仅要求所有测试通过，不强制要求覆盖率目标
- 80% 覆盖率为长期目标，非本阶段强制要求
- 仅修复单元测试
- 集成测试问题可稍后处理
- Documentation 测试命名空间从 `kuiper\tests\Documentation` 修正为 `kuiper\Documentation`
- reflection 测试命名空间从 `tests\kuiper\reflection` 修正为 `kuiper\reflection`
- 确保命名空间与 autoload-dev 配置一致
- Unicode 编码问题：更新测试预期以匹配实际 JSON 编码行为（Unicode 转义是正常的）
- 返回类型不匹配：更新测试预期以匹配实际返回类型（如 ClassMetadata 而非 ReflectionClass）

### Claude's Discretion
- 具体每个测试文件的修复顺序
- 临时文件的清理方式
- 错误信息的具体格式

### Deferred Ideas (OUT OF SCOPE)
None — discussion stayed within phase scope
</user_constraints>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| PHPUnit | 11.5.42 | 测试框架 | 项目已使用，支持 PHP 8.2 |
| PHP | 8.2.30 | 运行时 | 项目要求 PHP 8.1+ |
| Swoole | 6.1.4 | 协程支持 | 已安装，用于性能测试 |

### Supporting
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| phpspec/prophecy-phpunit | ^2.0 | Prophecy Mock 集成 | Web 模块测试需要 |
| swoole/ide-helper | ^6.0 | Swoole 类型提示 | 开发时自动补全 |

### Required Installations
```bash
composer require --dev phpspec/prophecy-phpunit:^2.0
```

## Architecture Patterns

### 命名空间修复模式

**问题：** 测试文件使用错误命名空间导致类加载失败

**当前 autoload-dev 配置：**
```json
"autoload-dev": {
    "psr-4": {
        "kuiper\\": "tests/"
    }
}
```

**错误模式：**
```php
// 错误 - 不会被 autoload-dev 加载
namespace tests\kuiper\reflection;
namespace kuiper\tests\Documentation;
namespace kuiper\cache\tests;  // 多了 tests 后缀

// 正确
namespace kuiper\reflection;
namespace kuiper\Documentation;
namespace kuiper\cache;
```

**修复策略：**
1. Documentation 测试：`kuiper\tests\Documentation` → `kuiper\Documentation`
2. Reflection 测试：`tests\kuiper\reflection` → `kuiper\reflection`
3. Cache 测试：`kuiper\cache\tests` → `kuiper\cache`

### Swoole 测试跳过模式

**问题：** Swoole 测试在没有 Swoole 环境时失败

**推荐模式：**
```php
public function testRequiresSwoole(): void
{
    if (!extension_loaded('swoole')) {
        $this->markTestSkipped('Swoole extension is not loaded');
    }
    // 或使用 PHPUnit 属性
}

/**
 * @requires extension swoole
 */
public function testWithSwooleAttribute(): void
{
    // 仅在 Swoole 可用时运行
}
```

**SwooleTableCache 特殊处理：**
```php
public function testSwooleTableCache(): void
{
    if (!class_exists(\Swoole\Table::class)) {
        $this->markTestSkipped('Swoole Table not available');
    }
    // 测试代码
}
```

### PHPUnit 11 迁移模式

**问题：** 部分断言使用已废弃的 API

**常用断言更新：**
```php
// 仍然有效 - 不需要更改
$this->assertIsArray($result);
$this->assertIsString($result);
$this->assertNull($result);
$this->assertTrue($result);
$this->assertFalse($result);

// 废弃警告通常来自：
// 1. withConsecutive() → 使用 with() 多次调用
// 2. 返回类型不匹配
```

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Mock 对象创建 | 手写 Mock 类 | PHPUnit createMock() | 标准实践，自动生成 |
| Swoole 检测 | 自定义检测逻辑 | extension_loaded() + class_exists() | 可靠，标准方法 |
| 测试跳过 | 条件判断后 return | markTestSkipped() | PHPUnit 原生支持，报告清晰 |

## Common Pitfalls

### Pitfall 1: 命名空间与 autoload-dev 不匹配
**What goes wrong:** 类 "kuiper\tests\Documentation\DocumentationTest" not found
**Why it happens:** 测试文件使用 `namespace kuiper\tests\Documentation` 但 autoload-dev 配置为 `kuiper\` 映射到 `tests/`
**How to avoid:** 所有测试命名空间必须以 `kuiper\` 开头，不包含 `tests` 子命名空间
**Warning signs:** PHPUnit 报告 "Class not found" 致命错误

### Pitfall 2: 源代码中残留调试代码
**What goes wrong:** 测试输出包含意外内容，可能导致断言失败
**Why it happens:** 开发时添加的 print_r/var_dump 未移除
**How to avoid:** 代码审查时检查所有 print_r/var_dump 调用
**Warning signs:** 发现 ComponentScanner 第 73 行有 print_r 调用

### Pitfall 3: Swoole 测试未条件跳过
**What goes wrong:** 测试在无 Swoole 环境下致命错误
**Why it happens:** 直接使用 Swoole 类而未检查扩展是否加载
**How to avoid:** 在 setUp() 或测试方法开头检查 extension_loaded('swoole')
**Warning signs:** "Class Swoole\Table not found" 错误

### Pitfall 4: 基类继承不一致
**What goes wrong:** 部分测试继承 PHPUnit TestCase，部分继承 kuiper\TestCase
**Why it happens:** 测试文件创建时未统一
**How to avoid:** 所有测试应继承 kuiper\TestCase
**Warning signs:** 命名空间问题通常伴随继承问题

## Code Examples

### 命名空间修复示例

**修复前 (tests/Documentation/DocumentationTest.php):**
```php
namespace kuiper\tests\Documentation;

use PHPUnit\Framework\TestCase;

abstract class DocumentationTest extends TestCase
```

**修复后:**
```php
namespace kuiper\Documentation;

use kuiper\TestCase;

abstract class DocumentationTest extends TestCase
```

### Swoole 条件跳过示例

**SwooleTableCacheTest.php:**
```php
public function testSetAndGet(): void
{
    if (!extension_loaded('swoole')) {
        $this->markTestSkipped('Swoole extension is not loaded');
    }

    $cache = new SwooleTableCache();
    // 测试代码
}
```

**CoroutineTest.php (setUp 方法):**
```php
protected function setUp(): void
{
    if (!extension_loaded('swoole')) {
        $this->markTestSkipped('Swoole extension is not loaded');
    }
    $this->resetCoroutineState();
}
```

### 移除调试代码示例

**修复前 (src/di/ComponentScanner.php:73):**
```php
try {
    print_r(['className' => $reflectionClass->getName(), 'attributes' => $reflectionClass->getAttributes($attributeClass, \ReflectionAttribute::IS_INSTANCEOF)]);
    foreach ($reflectionClass->getAttributes($attributeClass, \ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
```

**修复后:**
```php
try {
    foreach ($reflectionClass->getAttributes($attributeClass, \ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| PHPUnit 9/10 | PHPUnit 11 | 项目升级 | 需要更新废弃 API |
| 直接继承 PHPUnit TestCase | 继承 kuiper\TestCase | 框架标准化 | 统一测试基类 |
| 硬编码 Swoole 检测 | markTestSkipped() | 测试规范 | 更清晰的测试报告 |

**Deprecated/outdated:**
- `withConsecutive()` mock 方法：在 PHPUnit 11 中可能产生废弃警告
- 直接 `class_exists()` 检测后 return：应使用 `markTestSkipped()`

## Open Questions

1. **ComponentScanner print_r 是有意添加还是调试残留？**
   - What we know: 代码在 registerComponent 方法中
   - What's unclear: 是功能需求还是调试代码
   - Recommendation: 暂时移除，如果需要日志应使用 Logger

2. **RPC 测试中的 TestCase 基类是什么？**
   - What we know: tests/rpc 中无 TestCase.php 文件
   - What's unclear: 应该使用哪个 TestCase
   - Recommendation: 使用 kuiper\TestCase

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | PHPUnit 11.5.42 |
| Config file | phpunit.xml |
| Quick run command | `./vendor/bin/phpunit --no-coverage` |
| Full suite command | `./vendor/bin/phpunit` |

### Phase Requirements → Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| TEST-01 | 命名空间修复 | unit | `./vendor/bin/phpunit tests/Documentation/` | ✅ |
| TEST-02 | Prophecy 依赖 | unit | `./vendor/bin/phpunit tests/web/` | ✅ (修复后) |
| TEST-03 | Swoole 跳过 | unit | `./vendor/bin/phpunit tests/swoole/` | ✅ |
| TEST-04 | 源代码调试代码移除 | unit | `./vendor/bin/phpunit tests/di/ComponentScannerTest.php` | ✅ |

### Sampling Rate
- **Per task commit:** `./vendor/bin/phpunit --no-coverage`
- **Per wave merge:** `./vendor/bin/phpunit`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [x] `phpspec/prophecy-phpunit` — Web 模块测试需要
- [x] 命名空间修复 — Documentation, Reflection, Cache 模块
- [x] 调试代码移除 — ComponentScanner.php

## Specific Files to Modify

### Wave 1: 致命错误修复（优先级最高）

| File | Issue | Fix |
|------|-------|-----|
| `tests/Documentation/DocumentationTest.php` | 命名空间 `kuiper\tests\Documentation` | 改为 `kuiper\Documentation` |
| `tests/Documentation/DiContainerTest.php` | 命名空间继承错误 | 改为 `kuiper\Documentation` |
| `tests/Documentation/WebRoutingTest.php` | 命名空间错误 | 改为 `kuiper\Documentation` |
| `tests/Documentation/LoggerTest.php` | 命名空间错误 | 改为 `kuiper\Documentation` |
| `tests/rpc/**/*.php` | 缺少 TestCase 基类 | 确认使用 kuiper\TestCase |
| `tests/web/**/*.php` | 缺少 ProphecyTrait | 安装 phpspec/prophecy-phpunit |

### Wave 2: 源代码问题修复

| File | Issue | Fix |
|------|-------|-----|
| `src/di/ComponentScanner.php:73` | print_r 调试代码 | 移除整行 |

### Wave 3: 命名空间统一（运行时错误）

| File | Current Namespace | Target Namespace |
|------|-------------------|------------------|
| `tests/reflection/**/*.php` | `tests\kuiper\reflection` | `kuiper\reflection` |
| `tests/cache/CacheFixesTest.php` | `kuiper\cache\tests` | `kuiper\cache` |
| `tests/cache/FileDriverTest.php` | `tests\kuiper\cache` | `kuiper\cache` |

### Wave 4: Swoole 测试条件跳过

| File | Fix |
|------|-----|
| `tests/cache/SwooleTableCacheTest.php` | 添加 extension_loaded 检查 |
| `tests/swoole/CoroutineTest.php` | 已有检查，确认有效性 |
| `tests/rpc/transporter/SwooleTcpTransporterTest.php` | 添加跳过条件 |
| `tests/rpc/transporter/SwooleCoroutineTcpTransporterTest.php` | 添加跳过条件 |
| `tests/rpc/servicediscovery/SwooleTableServiceEndpointCacheTest.php` | 添加跳过条件 |

### Wave 5: 断言失败修复

| Module | Test File | Issue Type |
|--------|-----------|------------|
| serializer | SerializerTest.php | Unicode 编码预期 |
| serializer | SerializerComprehensiveTest.php | 类型断言 |
| reflection | ReflectionTypeTest.php | 返回类型预期 |
| reflection | ClassMetadataTest.php | 类型不匹配 |
| di | ComponentScannerTest.php | 组件扫描结果 |

## Sources

### Primary (HIGH confidence)
- PHPUnit 11 官方文档 - API 迁移指南
- composer.json 分析 - 依赖配置
- phpunit.xml 分析 - 测试配置

### Secondary (MEDIUM confidence)
- 项目源码分析 - ComponentScanner 调试代码
- 测试文件命名空间扫描 - 57 个文件使用错误命名空间

### Tertiary (LOW confidence)
- PHPUnit 废弃警告数量估计 - 需实际运行确认

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH - 已验证的 PHPUnit/Swoole 版本
- Architecture: HIGH - 已分析命名空间模式和测试结构
- Pitfalls: HIGH - 已识别具体问题和修复方案

**Research date:** 2026-03-04
**Valid until:** 30 days - 稳定的测试框架和模式
