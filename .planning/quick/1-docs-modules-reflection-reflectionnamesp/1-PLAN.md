---
phase: quick
plan: 1
type: execute
wave: 1
depends_on: []
files_modified:
  - docs/modules/reflection/reflection-namespace.md
autonomous: true
requirements:
  - REFL-DOC-01
must_haves:
  truths:
    - ReflectionNamespace 类的功能和使用方法有完整文档
    - 文档包含可运行的代码示例
    - 文档与现有反射模块文档风格一致
  artifacts:
    - path: docs/modules/reflection/reflection-namespace.md
      provides: ReflectionNamespace 类完整文档
      min_lines: 150
  key_links:
    - from: docs/modules/reflection/reflection-namespace.md
      to: docs/modules/reflection/index.md
      via: 导航链接
---

<objective>
为 ReflectionNamespace 类创建完整的文档，补充到 docs/modules/reflection/ 目录下。

Purpose: ReflectionNamespace 是反射模块的核心类之一，用于静态分析获取命名空间下的类元数据，支持文件缓存提高性能。当前文档缺少该类的说明。
Output: docs/modules/reflection/reflection-namespace.md 文档文件
</objective>

<execution_context>
@/home/yewenbin/.claude/get-shit-done/workflows/execute-plan.md
</execution_context>

<context>
@src/reflection/ReflectionNamespace.php
@docs/modules/reflection/index.md

## ReflectionNamespace 类核心功能

### 类职责
- 从 Composer ClassLoader 自动注册命名空间目录映射
- 通过静态分析获取指定命名空间下的所有类元数据
- 支持两级缓存：本地内存缓存 + PSR-6 文件缓存
- 文件签名验证确保缓存有效性

### 主要方法
- `__construct(ClassLoader $classLoader, ?CacheItemPoolInterface $fileCache = null, ?StaticClassAnalyzer $staticAnalyzer = null)` - 构造函数
- `register(string $namespace, string $dir): static` - 手动注册命名空间目录
- `getClasses(array $namespaces): array` - 获取类元数据（返回 ClassMetadata 映射）

### 缓存机制
- 本地缓存：基于目录哈希的内存缓存
- 文件缓存：PSR-6 CacheItemPoolInterface 实现
- 缓存失效：基于文件修改时间签名验证

### 使用场景
- ComponentScanner 扫描组件类
- 需要获取命名空间下所有类的场景
- 需要缓存类元数据以提高性能的场景
</context>

<tasks>

<task type="auto">
  <name>创建 ReflectionNamespace 文档</name>
  <files>docs/modules/reflection/reflection-namespace.md</files>
  <action>
创建 docs/modules/reflection/reflection-namespace.md 文档，包含以下内容：

1. **概述**：介绍 ReflectionNamespace 类的用途和特性
   - 静态分析获取类元数据（零代码执行）
   - 基于 Composer PSR-4 自动加载映射
   - 支持文件缓存提高性能

2. **基本用法**：
   - 从 ClassLoader 创建实例
   - 手动注册命名空间目录
   - 获取类元数据

3. **缓存配置**：
   - 本地内存缓存（自动）
   - PSR-6 文件缓存配置
   - 缓存失效机制

4. **完整示例**：
   - 基础使用示例
   - 带缓存的配置示例
   - 与 ComponentScanner 集成示例

5. **API 参考**：
   - 构造函数参数说明
   - 方法列表和返回值

6. **最佳实践**：
   - 缓存策略建议
   - 性能优化提示

文档风格参考 docs/modules/reflection/index.md，使用中文编写，包含可运行的 PHP 代码示例（使用 declare(strict_types=1)）。
  </action>
  <verify>
    <automated>test -f docs/modules/reflection/reflection-namespace.md && wc -l docs/modules/reflection/reflection-namespace.md | awk '{print $1}'</automated>
  </verify>
  <done>文档文件存在，行数不少于 150 行，包含完整的代码示例和 API 说明</done>
</task>

<task type="auto">
  <name>更新索引文档导航</name>
  <files>docs/modules/reflection/index.md</files>
  <action>
在 docs/modules/reflection/index.md 的"文档导航"部分添加 ReflectionNamespace 文档链接：

```markdown
## 文档导航

- [类型解析](type-parsing.md) - 详细的类型解析说明
- [PHPDoc 处理](phpdoc-processing.md) - PHPDoc 注解处理
- [ReflectionNamespace](reflection-namespace.md) - 命名空间类元数据获取
- [测试](testing.md) - 反射模块测试指南
```
  </action>
  <verify>
    <automated>grep -n "reflection-namespace.md" docs/modules/reflection/index.md</automated>
  </verify>
  <done>索引文档包含 reflection-namespace.md 的导航链接</done>
</task>

</tasks>

<verification>
- [ ] docs/modules/reflection/reflection-namespace.md 文件存在
- [ ] 文档包含完整的代码示例（使用 declare(strict_types=1)）
- [ ] 文档包含缓存配置说明
- [ ] 索引文档已更新导航链接
</verification>

<success_criteria>
1. ReflectionNamespace 文档创建完成，内容完整
2. 文档风格与现有反射模块文档保持一致
3. 索引文档导航已更新
</success_criteria>

<output>
After completion, no SUMMARY.md needed for quick plan.
</output>
