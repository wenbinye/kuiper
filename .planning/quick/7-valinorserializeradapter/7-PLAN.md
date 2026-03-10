---
phase: 7-valinorserializeradapter
plan: 7
type: execute
wave: 1
depends_on: []
files_modified:
  - src/serializer/adapter/ValinorSerializerAdapter.php
  - tests/serializer/ValinorSerializerAdapterTest.php
autonomous: true
requirements: []

must_haves:
  truths:
    - "normalize 方法使用 NormalizerBuilder + Format::array() / Format::json() 实现"
    - "denormalize 方法使用 MapperBuilder 创建 TreeMapper 实现"
    - "所有单元测试通过"
  artifacts:
    - path: "src/serializer/adapter/ValinorSerializerAdapter.php"
      provides: "Valinor 序列化器适配器"
      contains: "NormalizerBuilder"
      contains: "MapperBuilder"
  key_links: []
---

<objective>
验证 ValinorSerializerAdapter 实现是否符合设计要求：normalize 使用 NormalizerBuilder + Format，denormalize 使用 MapperBuilder。

Purpose: 确认现有实现已正确使用 Valinor 库
Output: 验证报告
</objective>

<execution_context>
@/home/yewenbin/.claude/get-shit-done/workflows/execute-plan.md
@/home/yewenbin/.claude/get-shit-done/templates/summary.md
</execution_context>

<context>
@src/serializer/adapter/ValinorSerializerAdapter.php
@tests/serializer/ValinorSerializerAdapterTest.php
</context>

<tasks>

<task type="auto">
  <name>Task 1: 验证 ValinorSerializerAdapter 实现</name>
  <files>src/serializer/adapter/ValinorSerializerAdapter.php</files>
  <action>
验证实现符合设计要求：
1. 检查 normalize 方法是否使用 NormalizerBuilder + Format::array() / Format::json()
2. 检查 denormalize 方法是否使用 MapperBuilder 创建 TreeMapper
3. 确认构造函数支持自定义 MapperBuilder 和 Normalizers
</action>
  <verify>
    <automated>grep -E "NormalizerBuilder|MapperBuilder|Format::" src/serializer/adapter/ValinorSerializerAdapter.php</automated>
  </verify>
  <done>
normalize 使用 NormalizerBuilder + Format::array() / Format::json() 实现
denormalize 使用 MapperBuilder 创建 TreeMapper 实现
  </done>
</task>

<task type="auto">
  <name>Task 2: 运行单元测试验证</name>
  <files>tests/serializer/ValinorSerializerAdapterTest.php</files>
  <action>
运行 ValinorSerializerAdapter 单元测试，确认所有测试通过：
- toJson 测试 (5个)
- fromJson 测试 (8个)
- normalize 测试 (4个)
- denormalize 测试 (2个)
- 其他边界情况测试 (3个)
</action>
  <verify>
    <automated>./vendor/bin/phpunit tests/serializer/ValinorSerializerAdapterTest.php</automated>
  </verify>
  <done>
所有 22 个测试通过，35 个断言全部成功
  </done>
</task>

</tasks>

<verification>
确认实现完全符合设计要求：
- normalize 方法实现: 使用 NormalizerBuilder + Format::array() / Format::json() ✓
- denormalize 方法实现: 使用 MapperBuilder 创建 TreeMapper ✓
- 测试覆盖: 22 个测试全部通过 ✓
</verification>

<success_criteria>
ValinorSerializerAdapter 实现已验证符合设计要求，所有测试通过，无需修改。
</success_criteria>

<output>
After completion, create `.planning/quick/7-valinorserializeradapter/7-valinorserializeradapter-7-SUMMARY.md`
</output>
