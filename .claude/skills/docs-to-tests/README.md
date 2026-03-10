# Docs to Tests Skill

从 Markdown 文档中的 PHP 代码示例生成集成测试。

## 功能

- 自动从 Markdown 文件提取 PHP 代码块
- 分析代码用途并生成对应的测试类
- 支持批量处理整个文档目录
- 自动适配代码以适应测试环境

## 文件结构

```
docs-to-tests/
├── SKILL.md                    # 技能定义文件
├── README.md                   # 说明文档
├── evals/
│   └── evals.json             # 测试用例定义
└── scripts/
    └── generate-tests.php     # 代码生成脚本
```

## 使用方法

### 在 Claude Code 中使用

当用户有以下需求时，Claude 会自动触发此技能：

- "从文档生成测试"
- "将 README 中的示例转为测试"
- "为文档中的代码示例创建集成测试"
- "验证文档代码示例是否可运行"

### 直接使用脚本

```bash
# 处理单个文档文件
php .skills/docs-to-tests/scripts/generate-tests.php docs/logger.md

# 处理整个文档目录
php .skills/docs-to-tests/scripts/generate-tests.php docs/
```

## 生成的测试结构

生成的测试文件位于 `tests/integration/` 目录，遵循以下结构：

```php
<?php

declare(strict_types=1);

namespace tests\integration;

use kuiper\TestCase;

/**
 * @covers \TargetClass
 * @group integration
 */
class ExampleIntegrationTest extends TestCase
{
    /**
     * 测试来自 docs/example.md 的代码示例
     *
     * 原始代码位置：docs/example.md:15
     */
    public function testFeature(): void
    {
        // 从文档提取的代码（适当修改以适应测试环境）
    }
}
```

## 支持的代码格式

### Markdown 代码块

支持以下格式的 PHP 代码块：

````markdown
```php
<?php
// 完整 PHP 代码
```

```php ?
// 代码片段（自动添加 <?php 前缀）
```
````

## 注意事项

1. **路径替换**：脚本会自动将硬编码的日志/缓存路径替换为临时目录
2. **输出捕获**：包含 `echo` 或 `var_dump` 的代码会被包装在输出缓冲中
3. **自动断言**：如果没有显式断言，会自动生成基本的存在性断言
4. **避免重复**：生成的测试会检查是否已存在相同测试类

## 开发

### 运行测试用例

```bash
# 使用 skill-creator 运行评估
python -m skill-creator.scripts.run_eval \
    --skill-path .skills/docs-to-tests \
    --eval-set .skills/docs-to-tests/evals/evals.json
```

### 添加新的测试用例

编辑 `evals/evals.json` 添加新的测试用例：

```json
{
  "skill_name": "docs-to-tests",
  "evals": [
    {
      "id": 3,
      "prompt": "新的测试提示",
      "expected_output": "期望的输出描述",
      "files": ["docs/new.md"]
    }
  ]
}
```
