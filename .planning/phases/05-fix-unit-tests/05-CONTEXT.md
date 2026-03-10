# Phase 5: 修复所有单元测试 - Context

**Gathered:** 2026-03-04
**Status:** Ready for planning

<domain>
## Phase Boundary

确保所有模块的单元测试能够通过。修复测试中的错误，包括类加载问题、断言失败、依赖缺失、命名空间错误等。目标是让 `./vendor/bin/phpunit tests/` 能够成功运行，不涉及功能代码的大规模重构。

</domain>

<decisions>
## Implementation Decisions

### 修复策略
- 按严重程度优先：先修复致命错误（类加载），再处理断言失败
- 确保测试套件能够完整运行后再逐个修复失败用例

### 依赖处理
- 缺失的测试依赖通过 composer 安装（如 phpspec/prophecy-phpunit）
- Swoole 协程相关依赖在测试中条件跳过

### Swoole 兼容性
- 检测 Swoole 环境和版本
- 不满足条件时使用 `markTestSkipped()` 自动跳过
- 不强制要求安装特定版本 Swoole

### PHPUnit 废弃警告
- 全部修复，更新代码以符合 PHPUnit 11 最新 API
- 共 17 个废弃警告需要处理

### 源代码修改
- 允许修改源代码：如果测试失败是因为源代码 bug，可以修复源代码
- 优先保证测试的正确性

### CI 要求
- 仅要求所有测试通过，不强制要求覆盖率目标
- 80% 覆盖率为长期目标，非本阶段强制要求

### 测试范围
- 仅修复单元测试
- 集成测试问题可稍后处理

### 命名空间修复
- Documentation 测试命名空间从 `kuiper\tests\Documentation` 修正为 `kuiper\Documentation`
- reflection 测试命名空间从 `tests\kuiper\reflection` 修正为 `kuiper\reflection`
- 确保命名空间与 autoload-dev 配置一致

### 断言预期更新
- Unicode 编码问题：更新测试预期以匹配实际 JSON 编码行为（Unicode 转义是正常的）
- 返回类型不匹配：更新测试预期以匹配实际返回类型（如 ClassMetadata 而非 ReflectionClass）

### Claude's Discretion
- 具体每个测试文件的修复顺序
- 临时文件的清理方式
- 错误信息的具体格式

</decisions>

<specifics>
## Specific Ideas

- 测试运行命令：`./vendor/bin/phpunit tests/`
- 现有 126 个测试文件，分布在 12 个目录
- PHPUnit 11.0+，配置在 phpunit.xml
- 基类：`kuiper\TestCase`（继承 PHPUnit TestCase）

</specifics>

<code_context>
## Existing Code Insights

### Reusable Assets
- `tests/TestCase.php`：基础测试类，所有测试应继承此类
- `tests/fixtures/`：测试数据目录
- `.planning/codebase/TESTING.md`：测试模式文档

### Established Patterns
- 命名空间：`kuiper\{module}` 对应 `tests/{module}/`
- 测试文件命名：`*Test.php` 后缀
- Mock 使用 PHPUnit 内置 MockObject 框架

### Integration Points
- composer.json autoload-dev：`"kuiper\\": "tests/"`
- phpunit.xml：测试配置，包含 unit 和 integration 套件

### 已知问题分类

**致命错误（需优先修复）：**
1. Documentation 测试：命名空间错误 `kuiper\tests\Documentation`
2. RPC 测试：缺少 `kuiper\rpc\registry\TestCase`
3. Web 测试：缺少 `Prophecy\PhpUnit\ProphecyTrait`
4. Swoole 测试：Swoole 扩展兼容性

**错误（Errors）：**
1. Cache 测试：缺少 `kuiper\swoole\Coroutine` 类引用
2. Serializer 测试：12 个错误
3. Reflection 测试：9 个错误
4. DI 测试：6 个错误（接口实例化问题）

**断言失败（Failures）：**
1. Reflection 测试：28 个失败
2. Serializer 测试：7 个失败
3. DI 测试：1 个失败（ComponentScanner）

**通过的模块：**
- helper：185 测试全部通过
- logger：155 测试通过（4 skipped）

</code_context>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope

</deferred>

---

*Phase: 05-fix-unit-tests*
*Context gathered: 2026-03-04*
