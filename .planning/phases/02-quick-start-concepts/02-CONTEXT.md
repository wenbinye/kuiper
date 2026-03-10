# Phase 2: 快速入门和核心概念 - Context

**Gathered:** 2026-03-03
**Status:** Ready for planning

## Phase Boundary

编写快速入门指南和核心概念文档，让新用户能在 10 分钟内运行第一个 Kuiper 应用并理解框架心智模型。这是**内容编写**阶段，基于 Phase 1 已建立的文档基础设施。

## Implementation Decisions

### 内容结构设计
- **渐进式学习路径**: 安装 → Hello World → 项目结构 → 核心概念
- **10分钟目标**: 快速入门教程应让用户在 10 分钟内看到运行结果
- **多层级内容**: 每个概念包含"是什么"、"为什么"、"怎么用"三个层次
- **可视化辅助**: 使用图表、代码高亮、注释增强理解

### 安装指南
- **前置条件清晰**: PHP 8.1+, Composer 2.x
- **多种安装方式**: Composer 创建项目、添加到现有项目
- **验证步骤**: 提供安装验证的测试代码
- **常见问题**: 收录安装过程中的常见错误和解决方案

### 快速入门教程
- **Hello World 示例**: 简单可运行的 Web 应用
- **分步指导**: 每一步都有清晰的说明和预期结果
- **代码解释**: 每段代码都有注释说明其作用
- **下一步指引**: 快速入门后的学习路径

### 核心概念文档
- **依赖注入 (DI)**:
  - 容器的作用和优势
  - #[Component]、#[Configuration]、#[Bean] 属性的使用
  - 组件扫描机制
  - 依赖注入的模式和最佳实践

- **属性系统**:
  - PHP 8 Attribute 的介绍
  - 框架提供的属性类型
  - 属性与反射的关系

- **应用生命周期**:
  - 应用启动流程
  - 请求处理流程
  - 容器构建过程

- **配置系统**:
  - config.php 和 container.php 的作用
  - 环境变量的使用
  - 配置的优先级和覆盖规则

### 内容风格
- **中文撰写**: 所有文档使用中文
- **新手友好**: 避免过度专业术语，或提供术语解释
- **代码示例完整**: 所有示例代码可复制粘贴运行
- **视觉层次**: 使用标题、列表、代码块、注意框等增强可读性

### Claude's Discretion
- 概念解释的具体深度和方式
- 代码示例的命名和复杂度
- 图表的样式和呈现方式
- 是否包含类比和比喻来解释抽象概念

## Specific Ideas

- 参考现有的 `src/logger/README.md` 文档风格
- 使用流程图展示应用启动和请求处理流程
- 使用对比表格展示传统方式 vs Kuiper 方式
- 添加"你知道吗？"小贴士提供额外信息

## Existing Code Insights

### Reusable Assets
- `docs/guide/getting-started.md`: 已创建的快速入门模板（需填充内容）
- `docs/guide/installation.md`: 已创建的安装指南模板（需填充内容）
- `docs/guide/project-structure.md`: 已创建的项目结构文档
- `src/logger/README.md`: 优秀的文档风格参考
- `.planning/codebase/ARCHITECTURE.md`: 架构分析文档，可作为概念文档基础
- `.planning/codebase/STRUCTURE.md`: 结构分析文档，可提取项目结构内容
- `demo/`: 示例应用，可作为快速入门的示例代码

### Established Patterns
- **PHP 8.1+ 代码风格**: declare(strict_types=1)
- **属性注解**: #[Component], #[Configuration], #[Bean]
- **PSR 标准遵循**: 在概念文档中解释框架如何遵循 PSR 标准

### Integration Points
- **VitePress 站点**: 内容将发布到 docs/ 目录
- **文档测试框架**: 示例代码需要有对应的测试用例

## Deferred Ideas

None — discussion stayed within phase scope.

---

*Phase: 02-quick-start-concepts*
*Context gathered: 2026-03-03*
