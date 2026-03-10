---
name: create-agents-verify-work
description: 使用 agent teams 自动化验证工作成果。Verifier Agent 调用 gsd:verify-work 获取检查指令，Checker Agent 执行检查并返回结果。
argument-hint: "<phase-number>"
allowed-tools:
  - Read
  - Bash
  - Glob
  - Grep
  - Edit
  - Write
  - Agent
---

<objective>
使用双 agent 团队自动化验证阶段工作成果，无需用户交互。

协作流程:
1. Verifier Agent: 调用 /gsd:verify-work [phase-number] 获取检查指令
2. Checker Agent: 根据检查指令执行检查
3. 结果汇总: 生成验证报告并写入 AGENT-UAT.md

适用于可自动化的验证场景（如测试运行、文件检查等）。
</objective>

<execution_context>
当前处于 GSD 工作流中，需要验证某个阶段的工作成果。
</execution_context>

<context>
Phase: $ARGUMENTS (必需)
- 必须提供阶段编号（如 "05"）
- Verifier Agent 将调用 /gsd:verify-work $ARGUMENTS 获取检查指令
</context>

<process>

<step name="validate_arguments">
验证参数:

如果 $ARGUMENTS 为空:
  显示错误: "请提供阶段编号，例如: /create-agents-verify-work 05"
  退出

PHASE_NUM=$ARGUMENTS
检查阶段目录是否存在:
  ```bash
  ls -d .planning/phases/${PHASE_NUM}*/ 2>/dev/null | head -1
  ```

如果不存在:
  显示错误: "阶段 $PHASE_NUM 不存在"
  退出
</step>

<step name="spawn_agents">
启动双 agent 团队:

**Verifier Agent** (subagent_type="general-purpose"):
- 任务: 调用 /gsd:verify-work [phase-number] 获取检查指令
- 输入: phase_number
- 输出: 检查指令列表

**Checker Agent** (subagent_type="general-purpose"):
- 任务: 根据检查指令执行检查
- 输入: 等待 Verifier Agent 的检查指令
- 输出: 检查结果

并行启动两个 agent。
</step>

<step name="verifier_work">
Verifier Agent 工作流程:

1. 调用 Skill 工具执行 gsd:verify-work:
   ```
   Skill(skill="gsd:verify-work", args=PHASE_NUM)
   ```

2. 从 gsd:verify-work 的输出中提取检查指令:
   - 读取 UAT.md 文件内容
   - 解析 Tests 部分
   - 提取每个测试的 expected 行为

3. 将检查指令转换为可执行的检查清单:

```json
{
  "phase": PHASE_NUM,
  "source": "gsd:verify-work",
  "checklist": [
    {
      "id": 1,
      "name": "测试名称",
      "expected": "期望行为描述",
      "check_type": "auto|manual",
      "command": "可执行的检查命令（如果是 auto）",
      "timeout": 60
    }
  ]
}
```

4. 将清单发送给 Checker Agent
</step>

<step name="checker_work">
Checker Agent 工作流程:

1. 接收来自 Verifier Agent 的检查清单
2. 对每个 check_type=auto 的检查项:
   - 执行 command
   - 捕获 exit_code, stdout, stderr
   - 验证结果是否符合 expected
   - 记录执行时间和输出
3. 对 check_type=manual 的检查项:
   - 标记为需要人工验证
   - 记录到报告
4. 将所有结果返回给 Verifier Agent
</step>

<step name="collect_results">
Verifier Agent 汇总结果:

1. 接收 Checker Agent 的结果
2. 生成验证报告:

```yaml
---
status: complete
phase: XX-name
source: gsd:verify-work
verified_at: [ISO timestamp]
---

## Summary

total: N
passed: N
failed: N
skipped: N
manual_required: N

## Checks

### 1. [测试名称] ✅
expected: "期望行为"
status: pass
auto_verified: true
output: |
  检查输出摘要

### 2. [测试名称] ❌
expected: "期望行为"
status: fail
auto_verified: true
output: |
  错误输出

### 3. [测试名称] ⏸️
expected: "期望行为"
status: manual_required
reason: "需要人工判断"

## Gaps (if any)

- truth: "期望行为"
  status: failed
  reason: "实际行为与期望不符"
  severity: major
  check_id: N
```

3. 写入文件: `.planning/phases/XX-name/{phase_num}-AGENT-UAT.md`
</step>

<step name="report_results">
向用户报告验证结果:

```
╔══════════════════════════════════════════════════════════════╗
║  Agent 团队验证完成                                          ║
╚══════════════════════════════════════════════════════════════╝

阶段: Phase {N} - {Name}
来源: /gsd:verify-work {N}

| 结果       | 数量 |
|------------|------|
| 通过       | {N}  |
| 失败       | {N}  |
| 需人工验证 | {N}  |
| 跳过       | {N}  |

[如果有失败]
### 自动检查失败项

{列出失败的检查项}

[如果有需人工验证]
### 需人工验证项

{列出需要人工判断的检查项}
建议运行 /gsd:verify-work {N} 进行人工验证

[如果全部通过]
✅ 所有自动化检查通过！

验证报告: .planning/phases/XX-name/{phase_num}-AGENT-UAT.md
```
</step>

</process>

<agent_definitions>

### Verifier Agent

**类型**: general-purpose
**任务**: 调用 gsd:verify-work 获取检查指令并汇总结果

**输入**:
- phase_number: 阶段编号

**工作流程**:
1. 调用 Skill(skill="gsd:verify-work", args=phase_number)
2. 读取生成的 UAT.md 文件
3. 解析检查项，区分可自动验证和需人工验证
4. 生成检查清单发送给 Checker Agent
5. 接收 Checker Agent 结果
6. 汇总生成最终报告

**输出**:
- {phase_num}-AGENT-UAT.md: 自动化验证报告

### Checker Agent

**类型**: general-purpose
**任务**: 执行检查命令

**输入**:
- checklist: 来自 Verifier Agent 的检查清单

**工作流程**:
1. 读取检查清单
2. 执行每个 auto 类型的检查
3. 收集结果
4. 返回给 Verifier Agent

**输出**:
- results: 每项检查的结果

</agent_definitions>

<example_usage>

### 示例: 验证阶段 05

```
/create-agents-verify-work 05
```

执行流程:
1. Verifier Agent 调用 /gsd:verify-work 05
2. gsd:verify-work 生成 05-UAT.md 并提取测试项
3. Verifier 解析测试项，生成可自动化检查的清单
4. Checker Agent 执行检查命令
5. Verifier 汇总结果生成 05-AGENT-UAT.md

</example_usage>

<notes>

**必需参数**: 此命令必须提供 phase-number 参数，例如:
```
/create-agents-verify-work 05
```

**与 gsd:verify-work 的关系**:
- 本命令使用 gsd:verify-work 作为信息来源
- gsd:verify-work 生成 UAT.md（人工验证）
- 本命令生成 AGENT-UAT.md（自动验证）

**适用场景**:
- gsd:verify-work 中可自动验证的测试项
- 不需要人工判断的检查（如命令执行、文件存在等）

</notes>
