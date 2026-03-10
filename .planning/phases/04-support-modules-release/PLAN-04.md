---
phase: 04-support-modules-release
plan: 04
type: execute
wave: 2
depends_on:
  - "04-support-modules-release/PLAN-01"
  - "04-support-modules-release/PLAN-02"
  - "04-support-modules-release/PLAN-03"
files_modified:
  - docs/guide/best-practices.md
  - docs/guide/troubleshooting.md
  - docs/api/attributes.md
  - docs/api/interfaces.md
  - docs/api/exceptions.md
  - .planning/phases/04-support-modules-release/RELEASE-VERIFICATION.md
autonomous: true
requirements:
  - BEST-01
  - BEST-02
  - BEST-03
  - BEST-04
  - BEST-05
  - API-01
  - API-02
  - API-03
  - API-04
  - TROUBLE-01
  - TROUBLE-02
  - TROUBLE-03
  - TROUBLE-04
  - RELEASE-01
  - RELEASE-02
  - RELEASE-03
  - RELEASE-04

must_haves:
  truths:
    - "开发者可以查看最佳实践文档了解项目结构最佳实践"
    - "开发者可以查看最佳实践文档了解依赖注入最佳实践"
    - "开发者可以查看最佳实践文档了解错误处理最佳实践"
    - "开发者可以查看最佳实践文档了解性能优化建议"
    - "开发者可以查看最佳实践文档了解安全实践指南"
    - "开发者可以查看故障排查文档了解常见错误和解决方案"
    - "开发者可以查看故障排查文档了解调试技巧指南"
    - "开发者可以查看故障排查文档了解性能问题诊断"
    - "开发者可以查看故障排查文档了解日志分析方法"
    - "开发者可以查看 API 参考文档了解属性参考"
    - "开发者可以查看 API 参考文档了解配置参考"
    - "开发者可以查看 API 参考文档了解公共 API 接口"
    - "开发者可以查看 API 参考文档了解异常类型"
    - "发布验证报告存在且所有检查项已验证"
  artifacts:
    - path: "docs/guide/best-practices.md"
      provides: "最佳实践指南"
      min_lines: 500
    - path: "docs/guide/troubleshooting.md"
      provides: "故障排查指南"
      min_lines: 400
    - path: "docs/api/attributes.md"
      provides: "属性参考文档"
      min_lines: 300
    - path: "docs/api/interfaces.md"
      provides: "接口参考文档"
      min_lines: 250
    - path: "docs/api/exceptions.md"
      provides: "异常类型参考"
      min_lines: 200
    - path: ".planning/phases/04-support-modules-release/RELEASE-VERIFICATION.md"
      provides: "发布验证报告"
      min_lines: 150
  key_links:
    - from: "docs/guide/best-practices.md"
      to: "docs/modules/"
      via: "模块文档引用"
      pattern: "模块"
    - from: "docs/guide/troubleshooting.md"
      to: "docs/modules/"
      via: "模块文档引用"
      pattern: "模块"
    - from: "docs/api/attributes.md"
      to: "src/"
      via: "属性实现引用"
      pattern: "attribute"
---

<objective>
编写 Kuiper 框架的最佳实践指南、故障排查指南、API 参考文档，并执行发布标准验证。

目的：为开发者提供完整的使用指南和参考文档，确保框架达到正式发布的质量标准。

输出：5 个文档文件（最佳实践、故障排查、API 参考）和 1 个发布验证报告。
</objective>

<execution_context>
@/home/yewenbin/.claude/get-shit-done/workflows/execute-plan.md
@/home/yewenbin/.claude/get-shit-done/templates/summary.md
</execution_context>

<context>
@.planning/STATE.md
@.planning/ROADMAP.md
@.planning/REQUIREMENTS.md
@.planning/phases/04-support-modules-release/04-CONTEXT.md
@.planning/phases/04-support-modules-release/04-RESEARCH.md
@.planning/codebase/ARCHITECTURE.md
@.planning/codebase/CONVENTIONS.md
@.planning/codebase/CONCERNS.md

# 已完成的文档参考
@docs/modules/cache/
@docs/modules/logger/
@docs/modules/reflection/
@docs/modules/swoole/
@docs/modules/di/
@docs/modules/web/
@docs/modules/rpc/

# VitePress 配置
@docs/.vitepress/config.ts
</context>

<tasks>

<task type="auto">
  <name>Task 1: 创建最佳实践指南</name>
  <files>docs/guide/best-practices.md</files>
  <action>
创建最佳实践指南 (docs/guide/best-practices.md)。

**最佳实践指南应包含：**
1. 项目结构最佳实践 (BEST-01)：
   - 目录组织策略
   - 模块划分原则
   - 命名约定
   - 文件组织建议

2. 依赖注入最佳实践 (BEST-02)：
   - 构造函数注入优先
   - 避免循环依赖
   - 作用域选择
   - Bean 命名规范

3. 错误处理最佳实践 (BEST-03)：
   - 异常层次结构
   - 自定义异常
   - 错误日志记录
   - 用户友好的错误消息

4. 性能优化建议 (BEST-04)：
   - 缓存策略
   - 数据库查询优化
   - 连接池配置
   - 协程使用建议
   - 内存管理

5. 安全实践指南 (BEST-05)：
   - 输入验证
   - 输出转义
   - CSRF 防护
   - 认证授权
   - 敏感数据处理

**包含完整的代码示例和反模式对比**

参考现有文档和代码库中的最佳实践。
  </action>
  <verify>
    <automated>grep -c "项目结构" docs/guide/best-practices.md | head -1</automated>
    <automated>grep -c "依赖注入" docs/guide/best-practices.md | head -1</automated>
    <automated>grep -c "错误处理" docs/guide/best-practices.md | head -1</automated>
    <automated>grep -c "性能优化" docs/guide/best-practices.md | head -1</automated>
    <automated>grep -c "安全" docs/guide/best-practices.md | head -1</automated>
  </verify>
  <done>
    - 包含所有五个方面的最佳实践
    - 每个方面都有具体建议和示例
    - 包含反模式对比
  </done>
</task>

<task type="auto">
  <name>Task 2: 创建故障排查指南</name>
  <files>docs/guide/troubleshooting.md</files>
  <action>
创建故障排查指南 (docs/guide/troubleshooting.md)。

**故障排查指南应包含：**
1. 常见错误和解决方案 (TROUBLE-01)：
   - 安装问题
   - 配置错误
   - 运行时错误
   - 模块特定问题

2. 调试技巧指南 (TROUBLE-02)：
   - 启用调试模式
   - 日志分析
   - 断点调试
   - 性能分析工具

3. 性能问题诊断 (TROUBLE-03)：
   - 缓存命中率低
   - 数据库查询慢
   - 内存泄漏
   - 连接池耗尽
   - 协程阻塞

4. 日志分析方法 (TROUBLE-04)：
   - 日志级别配置
   - 日志过滤
   - 日志聚合
   - 日志可视化

**按模块组织常见问题，包含症状、原因和解决方案**

参考各模块文档中的故障排查部分。
  </action>
  <verify>
    <automated>grep -c "常见错误" docs/guide/troubleshooting.md | head -1</automated>
    <automated>grep -c "调试技巧" docs/guide/troubleshooting.md | head -1</automated>
    <automated>grep -c "性能问题" docs/guide/troubleshooting.md | head -1</automated>
    <automated>grep -c "日志分析" docs/guide/troubleshooting.md | head -1</automated>
  </verify>
  <done>
    - 包含所有四个方面的故障排查内容
    - 按模块组织常见问题
    - 包含症状、原因和解决方案
  </done>
</task>

<task type="auto">
  <name>Task 3: 创建 API 参考文档</name>
  <files>docs/api/attributes.md, docs/api/interfaces.md, docs/api/exceptions.md</files>
  <action>
创建 API 参考文档。

**属性参考文档 (docs/api/attributes.md) 应包含 (API-01)：**
- #[Component] 组件属性
- #[Configuration] 配置类属性
- #[Bean] Bean 定义属性
- #[Controller] 控制器属性
- 路由属性（#[GetMapping]、#[PostMapping] 等）
- #[Inject] 注入属性
- RPC 相关属性

**接口参考文档 (docs/api/interfaces.md) 应包含 (API-02, API-03)：**
- PSR-11：ContainerInterface
- PSR-3：LoggerInterface
- PSR-6：CacheItemPoolInterface
- PSR-16：CacheInterface
- PSR-7：ServerRequestInterface、ResponseInterface
- 框架核心接口

**异常类型参考 (docs/api/exceptions.md) 应包含 (API-04)：**
- 各模块的异常类型
- 异常层次结构
- 异常使用场景

**使用 Phase 1 自动生成的属性文档作为基础**

参考 src/ 目录下的属性和接口定义。
  </action>
  <verify>
    <automated>grep -c "#\[Component\]" docs/api/attributes.md | head -1</automated>
    <automated>grep -c "#\[Controller\]" docs/api/attributes.md | head -1</automated>
    <automated>grep -c "ContainerInterface" docs/api/interfaces.md | head -1</automated>
    <automated>grep -c "CacheInterface" docs/api/interfaces.md | head -1</automated>
  </verify>
  <done>
    - 属性参考包含所有框架属性
    - 接口参考包含 PSR 和框架接口
    - 异常类型参考包含主要异常类型
  </done>
</task>

<task type="auto">
  <name>Task 4: 执行发布标准验证</name>
  <files>.planning/phases/04-support-modules-release/RELEASE-VERIFICATION.md</files>
  <action>
执行发布标准验证并创建验证报告。

**验证报告应包含：**
1. 建立发布检查清单 (RELEASE-01)：
   - 文档完整性检查
   - 链接有效性检查
   - 代码示例验证
   - 拼写和语法检查

2. 文档完整性验证 (RELEASE-02)：
   - 所有需求映射到文档
   - 所有模块文档完成
   - 所有子文档覆盖
   - 导航结构完整

3. 示例代码可运行验证 (RELEASE-03)：
   - 文档测试框架运行
   - 关键示例手动测试
   - 依赖关系验证

4. 多层级内容验证 (RELEASE-04)：
   - 新手视角：快速入门是否清晰
   - 中级视角：概念是否准确
   - 专业视角：高级内容是否深入
   - 实战视角：示例是否实用

**创建验证报告，列出所有检查项和结果**

执行实际的验证步骤并记录结果。
  </action>
  <verify>
    <automated>grep -c "发布检查" .planning/phases/04-support-modules-release/RELEASE-VERIFICATION.md | head -1</automated>
    <automated>grep -c "完整性" .planning/phases/04-support-modules-release/RELEASE-VERIFICATION.md | head -1</automated>
    <automated>grep -c "验证" .planning/phases/04-support-modules-release/RELEASE-VERIFICATION.md | head -1</automated>
  </verify>
  <done>
    - 验证报告包含所有检查项
    - 每个检查项有明确的结果
    - 包含发现的问题和修复建议
  </done>
</task>

</tasks>

<verification>
1. 所有文档文件存在于 docs/guide/ 和 docs/api/ 目录
2. 最佳实践指南包含所有五个方面
3. 故障排查指南包含所有四个方面
4. API 参考文档包含属性、接口和异常
5. 发布验证报告存在且包含所有检查项
6. 文档使用中文编写
7. 所有链接有效
</verification>

<success_criteria>
- 最佳实践文档覆盖了 BEST-01 到 BEST-05 所有需求
- 故障排查文档覆盖了 TROUBLE-01 到 TROUBLE-04 所有需求
- API 参考文档覆盖了 API-01 到 API-04 所有需求
- 发布验证覆盖了 RELEASE-01 到 RELEASE-04 所有需求
- 文档结构清晰，易于导航
- 示例代码完整可运行
- 文档内容与源码实现一致
- 开发者能够根据文档解决常见问题
- 框架达到正式发布的文档质量标准
</success_criteria>

<output>
After completion, create `.planning/phases/04-support-modules-release/04-04-SUMMARY.md`
</output>
