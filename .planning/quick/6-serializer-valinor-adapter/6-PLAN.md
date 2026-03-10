---
phase: 6-serializer-valinor-adapter
plan: 6
type: execute
wave: 1
depends_on: []
files_modified:
  - docs/modules/serializer/valinor.md
autonomous: true
requirements:
  - SERIALIZER-VALINOR-01

must_haves:
  truths:
    - "用户能够了解如何配置和使用 Valinor 序列化适配器"
    - "用户能够理解 Valinor 适配器与 Kuiper 序列化器的区别"
    - "用户可以根据文档成功切换到 Valinor 序列化器"
  artifacts:
    - path: "docs/modules/serializer/valinor.md"
      provides: "Valinor 适配器详细文档"
      min_lines: 150
  key_links:
    - from: "docs/modules/serializer/valinor.md"
      to: "docs/modules/serializer/configuration.md"
      via: "references Valinor configuration options"
      pattern: "\\[Valinor 配置\\]|Valinor.*配置"
    - from: "docs/modules/serializer/valinor.md"
      to: "src/serializer/adapter/ValinorSerializerAdapter.php"
      via: "documents the adapter implementation"
      pattern: "ValinorSerializerAdapter"
---

<objective>
为 Kuiper 框架的序列化模块添加 Valinor 适配器文档，详细说明如何配置和使用 Valinor 序列化引擎，以及它与 Kuiper 原生序列化器的对比。

Purpose: 完善序列化模块文档，使用户了解并能够使用 Valinor 作为替代序列化引擎
Output: Valinor 适配器使用指南文档
</objective>

<execution_context>
@/home/yewenbin/.claude/get-shit-done/workflows/execute-plan.md
@/home/yewenbin/.claude/get-shit-done/templates/summary.md
</execution_context>

<context>
@.planning/PROJECT.md
@.planning/ROADMAP.md
@.planning/STATE.md

@docs/modules/serializer/index.md
@docs/modules/serializer/configuration.md
@src/serializer/SerializerConfiguration.php
@src/serializer/adapter/ValinorSerializerAdapter.php
</context>

<tasks>

<task type="auto">
  <name>Task 1: 创建 Valinor 适配器文档</name>
  <files>docs/modules/serializer/valinor.md</files>
  <action>
创建 Valinor 适配器详细文档，包含以下内容：
1. Valinor 适配器简介 - 说明 Valinor 库的作用和优势
2. 安装 Valinor - 说明如何通过 composer 安装依赖
3. 配置 Valinor 适配器 - 详细说明如何通过环境变量和配置文件切换到 Valinor
4. Valinor 与 Kuiper 序列化器对比 - 说明两者的差异、优缺点和适用场景
5. 使用示例 - 提供具体的代码示例展示 Valinor 的使用
6. 错误处理 - 说明 Valinor 特有的错误处理机制
7. 性能考虑 - 说明使用 Valinor 的性能特点
8. 最佳实践 - 提供使用 Valinor 适配器的最佳实践建议

特别关注以下技术细节：
- Valinor 适配器实现了 SerializerInterface 接口
- 通过 SERIALIZER_TYPE 环境变量切换序列化器类型
- Valinor 提供更强大的类型推断和详细的错误报告
- Valinor 支持编译缓存优化性能
- 适配器会将 Kuiper 的 Normalizer 注册为 Valinor 的转换器
  </action>
  <verify>
    <automated>ls docs/modules/serializer/valinor.md</automated>
  </verify>
  <done>
    创建了包含以上所有内容的 Valinor 适配器文档，内容不少于 150 行，提供了清晰的配置和使用说明。
  </done>
</task>

</tasks>

<verification>
检查 Valinor 文档是否涵盖了配置方式、使用示例和与原生序列化器的对比。
确认文档链接到配置参考页面。
验证代码示例的准确性。
</verification>

<success_criteria>
成功创建了详细的 Valinor 适配器文档，用户可以根据文档了解和使用 Valinor 作为 Kuiper 的序列化引擎。
文档内容完整，示例清晰，与其他文档风格一致。
</success_criteria>

<output>
After completion, create `.planning/phases/6-serializer-valinor-adapter/6-serializer-valinor-adapter-6-SUMMARY.md`
</output>