# Phase 5: 修复所有单元测试 - 执行计划

**Created:** 2026-03-04
**Status:** Ready for Execution
**Total Plans:** 6

## 概述

本阶段旨在修复 Kuiper 框架的所有单元测试，确保测试套件能够完整运行。问题主要包括：
- 命名空间不匹配导致类加载失败
- 缺失的 Composer 依赖
- 源代码中的调试代码
- Swoole 扩展相关测试处理
- 断言失败和 PHPUnit 废弃警告

## 计划列表

| Plan | Wave | 描述 | 依赖 | 文件数 |
|------|------|------|------|--------|
| 05-01 | 1 | 致命错误修复 - 命名空间和依赖 | 无 | 5 |
| 05-02 | 2 | 源代码问题修复 - 移除调试代码 | 05-01 | 1 |
| 05-03 | 3 | 命名空间统一 - 运行时错误修复 | 05-02 | 25+ |
| 05-04 | 4 | Swoole 测试条件跳过 | 05-03 | 6 |
| 05-05 | 5 | 断言失败修复 | 05-04 | 5+ |
| 05-06 | 6 | 最终验证和清理 | 05-05 | 0 |

## Wave 执行顺序

```
Wave 1: 致命错误修复
    └── 05-01: 命名空间 + 依赖安装

Wave 2: 源代码修复
    └── 05-02: ComponentScanner 调试代码

Wave 3: 运行时错误修复
    └── 05-03: 命名空间统一 (reflection/cache/serializer)

Wave 4: 条件跳过
    └── 05-04: Swoole 测试条件跳过

Wave 5: 断言修复
    └── 05-05: 断言失败 + PHPUnit 废弃警告

Wave 6: 验证
    └── 05-06: 最终验证和清理
```

## 关键决策

根据 05-CONTEXT.md 中的用户决策：

1. **修复策略**: 按严重程度优先（致命错误 → 错误 → 失败）
2. **依赖处理**: 通过 composer 安装缺失依赖
3. **Swoole 兼容性**: 使用 `markTestSkipped()` 条件跳过
4. **源代码修改**: 允许修改源代码修复 bug
5. **命名空间**: 与 autoload-dev 配置保持一致
6. **断言预期**: 更新预期以匹配实际行为

## Success Criteria

本阶段成功的标准：

1. ✅ 运行 `./vendor/bin/phpunit tests/` 无致命错误
2. ✅ 所有模块测试能够运行（即使有少量失败）
3. ✅ 命名空间问题全部解决
4. ✅ `phpspec/prophecy-phpunit` 依赖已安装
5. ✅ Swoole 测试在无 Swoole 环境下能够跳过
6. ✅ ComponentScanner 中无调试代码

## 验证命令

```bash
# 完整测试套件
./vendor/bin/phpunit tests/ --no-coverage

# 检查无致命错误
./vendor/bin/phpunit tests/ --no-coverage 2>&1 | grep -i "fatal" || echo "OK"

# 检查无类加载错误
./vendor/bin/phpunit tests/ --no-coverage 2>&1 | grep -i "class.*not found" || echo "OK"
```

## 文件修改概览

### Wave 1
- `tests/Documentation/*.php` (4 files) - 命名空间修正
- `composer.json` - 添加 prophecy-phpunit 依赖
- `tests/web/test/WebTestCase.php` - 添加 ProphecyTrait

### Wave 2
- `src/di/ComponentScanner.php` - 移除 print_r

### Wave 3
- `tests/reflection/*.php` (20 files) - 命名空间修正
- `tests/cache/*.php` (2 files) - 命名空间修正
- `tests/serializer/*.php` (3 files) - 命名空间修正

### Wave 4
- `tests/cache/SwooleTableCacheTest.php` - 条件跳过
- `tests/swoole/*.php` (2 files) - 条件跳过
- `tests/rpc/**/Swoole*.php` (3 files) - 条件跳过

### Wave 5
- `tests/serializer/*.php` - 断言预期更新
- `tests/reflection/*.php` - 返回类型预期更新
- `tests/di/ComponentScannerTest.php` - 断言预期更新

## 风险和缓解

| 风险 | 缓解措施 |
|------|----------|
| 批量修改命名空间可能遗漏 | 使用 grep 验证无残留错误命名空间 |
| PHPUnit 废弃警告较多 | 优先修复关键警告，其他可后续处理 |
| Swoole 测试可能需要实际环境 | 确保条件跳过逻辑完善 |
| 断言失败可能涉及实际 bug | 分析根因，必要时修复源代码 |

## 后续工作

本阶段完成后：
1. 测试覆盖率提升（长期目标 80%）
2. 集成测试修复（如有需要）
3. CI/CD 流程完善
4. 定期运行测试确保无回归
