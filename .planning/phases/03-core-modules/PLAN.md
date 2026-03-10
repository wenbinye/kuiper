---
phase: 03-core-modules
plan: 01
type: execute
wave: 1
depends_on: []
files_modified:
  - docs/modules/web/index.md
  - docs/modules/web/routing.md
  - docs/modules/web/controller.md
  - docs/modules/web/middleware.md
  - docs/modules/web/request-response.md
  - docs/modules/web/views.md
  - docs/modules/web/error-handling.md
  - docs/modules/web/testing.md
autonomous: true
requirements:
  - WEB-01
  - WEB-02
  - WEB-03
  - WEB-04
  - WEB-05
  - WEB-06
  - WEB-07
  - WEB-08

must_haves:
  truths:
    - "开发者可以查看 Web 模块文档了解路由定义方式"
    - "开发者可以查看 Web 模块文档了解控制器创建方法"
    - "开发者可以查看 Web 模块文档了解中间件使用"
    - "开发者可以查看 Web 模块文档了解请求处理和响应生成"
    - "开发者可以查看 Web 模块文档了解视图集成"
    - "开发者可以查看 Web 模块文档了解错误处理"
    - "开发者可以查看 Web 模块文档了解测试方法"
  artifacts:
    - path: "docs/modules/web/index.md"
      provides: "Web 模块概述文档"
      min_lines: 100
    - path: "docs/modules/web/routing.md"
      provides: "路由定义文档"
      min_lines: 200
    - path: "docs/modules/web/controller.md"
      provides: "控制器创建指南"
      min_lines: 200
    - path: "docs/modules/web/middleware.md"
      provides: "中间件使用文档"
      min_lines: 250
    - path: "docs/modules/web/request-response.md"
      provides: "请求处理和响应生成文档"
      min_lines: 200
    - path: "docs/modules/web/views.md"
      provides: "视图集成文档"
      min_lines: 200
    - path: "docs/modules/web/error-handling.md"
      provides: "错误处理指南"
      min_lines: 150
    - path: "docs/modules/web/testing.md"
      provides: "Web 模块测试用例"
      min_lines: 150
  key_links:
    - from: "docs/modules/web/routing.md"
      to: "src/web/attribute"
      via: "路由属性引用"
      pattern: "kuiper\\\\web\\\\attribute"
    - from: "docs/modules/web/controller.md"
      to: "src/web/controller"
      via: "控制器基类引用"
      pattern: "AbstractController|ControllerInterface"
---

<objective>
为 Kuiper 框架的 Web 模块编写完整的使用文档，涵盖路由定义、控制器创建、中间件使用、请求处理、响应生成、视图集成、错误处理和测试。

目的：让开发者能够快速掌握 Web 框架的使用方法，构建功能完整的 Web 应用。

输出：8 个 Web 模块文档文件，包含概述、路由、控制器、中间件、请求响应、视图、错误处理和测试。
</objective>

<execution_context>
@/home/yewenbin/.claude/get-shit-done/workflows/execute-plan.md
@/home/yewenbin/.claude/get-shit-done/templates/summary.md
</execution_context>

<context>
@.planning/STATE.md
@.planning/ROADMAP.md
@.planning/REQUIREMENTS.md
@.planning/phases/03-core-modules/03-CONTEXT.md
@.planning/phases/03-core-modules/03-RESEARCH.md
@.planning/codebase/ARCHITECTURE.md
@.planning/codebase/STRUCTURE.md

# 源码参考
@src/web/AttributeProcessor.php
@src/web/attribute/
@src/web/controller/
@src/web/middleware/
@src/web/view/
@src/web/handler/
@src/web/exception/

# 文档模式参考
@src/logger/README.md

# 现有文档参考
@docs/guide/getting-started.md
@docs/concepts/dependency-injection.md
@docs/concepts/attributes.md

# VitePress 配置
@docs/.vitepress/config.ts
</context>

<tasks>

<task type="auto">
  <name>Task 1: 创建 Web 模块概述和路由定义文档</name>
  <files>docs/modules/web/index.md, docs/modules/web/routing.md</files>
  <action>
创建 Web 模块概述文档 (docs/modules/web/index.md) 和路由定义文档 (docs/modules/web/routing.md)。

**概述文档 (index.md) 应包含：**
1. 模块简介：基于 Slim 4 的 Web 框架，PSR-7 兼容
2. 特性列表：路由属性、控制器、中间件、视图支持、错误处理
3. 快速开始：最简单的 Hello World 示例
4. 文档导航：各子文档的链接

**路由文档 (routing.md) 应包含：**
1. 路由属性介绍：#[GetMapping], #[PostMapping], #[PutMapping], #[DeleteMapping], #[PatchMapping], #[RequestMapping]
2. 路径参数：{id} 占位符、可选参数、约束条件
3. 路由命名：name 参数的使用
4. 路由分组：在控制器类级别使用 #[RequestMapping]
5. 完整示例：一个带各种路由类型的用户管理控制器

**参考 src/web/attribute/ 下的属性实现编写示例代码**

遵循 src/logger/README.md 的文档结构模式。
所有示例代码必须完整可运行，包含 declare(strict_types=1) 和必要的 use 语句。
  </action>
  <verify>
    <automated>ls -la docs/modules/web/ | grep -E "index.md|routing.md"</automated>
    <automated>grep -c "特性" docs/modules/web/index.md | head -1</automated>
    <automated>grep -c "#\[GetMapping\]" docs/modules/web/routing.md | head -1</automated>
  </verify>
  <done>
    - docs/modules/web/index.md 存在且包含模块概述
    - docs/modules/web/routing.md 存在且包含路由属性使用示例
    - 示例代码完整可运行
  </done>
</task>

<task type="auto">
  <name>Task 2: 创建控制器和中间件文档</name>
  <files>docs/modules/web/controller.md, docs/modules/web/middleware.md</files>
  <action>
创建控制器文档 (docs/modules/web/controller.md) 和中间件文档 (docs/modules/web/middleware.md)。

**控制器文档应包含：**
1. 控制器定义：#[Controller] 和 #[Component] 的使用
2. 控制器基类：ControllerInterface 和 AbstractController 的说明
3. 依赖注入：在控制器中注入服务的示例
4. 请求处理：获取请求参数、文件上传、路径参数
5. 响应生成：返回数组、字符串、JSON 响应
6. 完整示例：用户管理控制器

**中间件文档应包含：**
1. 中间件概念：中间件的执行顺序和作用
2. 内置中间件：
   - #[CsrfToken]: CSRF 保护
   - #[LoginOnly]: 登录验证
   - #[PreAuthorize]: 权限控制
   - #[RateLimit]: 速率限制
   - #[ErrorHandler]: 异常处理
3. 中间件属性使用：在方法和类级别应用
4. 自定义中间件：如何创建和使用自定义中间件
5. 中间件顺序：中间件执行顺序的说明

**参考 src/web/middleware/ 和 src/web/attribute/ 下的实现**

所有示例代码必须包含实际的使用场景，如用户认证、API 速率限制等。
  </action>
  <verify>
    <automated>grep -c "#\[Controller\]" docs/modules/web/controller.md | head -1</automated>
    <automated>grep -c "中间件" docs/modules/web/middleware.md | head -1</automated>
    <automated>grep -c "#\[CsrfToken\]" docs/modules/web/middleware.md | head -1</automated>
  </verify>
  <done>
    - docs/modules/web/controller.md 包含控制器使用示例
    - docs/modules/web/middleware.md 包含所有内置中间件的说明
    - 示例代码展示实际使用场景
  </done>
</task>

<task type="auto">
  <name>Task 3: 创建请求响应、视图、错误处理和测试文档</name>
  <files>docs/modules/web/request-response.md, docs/modules/web/views.md, docs/modules/web/error-handling.md, docs/modules/web/testing.md</files>
  <action>
创建请求响应、视图、错误处理和测试文档。

**请求响应文档 (request-response.md) 应包含：**
1. 请求对象：PSR-7 ServerRequestInterface 的使用
2. 获取参数：查询参数、POST 数据、路径参数、Header
3. 文件上传：UploadedFile 的使用
4. 响应格式：数组、JSON、字符串响应
5. 响应头：设置自定义响应头
6. Cookie 操作：读取和设置 Cookie
7. 响应状态码：自定义 HTTP 状态码

**视图文档 (views.md) 应包含：**
1. 视图集成概述：PhpView 和 TwigView
2. PhpView 使用：PHP 模板的基本用法
3. TwigView 使用：Twig 模板的基本用法
4. 视图渲染：render 方法的使用
5. 模板变量：传递数据到模板
6. ViewAwareTrait 使用：在控制器中使用视图

**错误处理文档 (error-handling.md) 应包含：**
1. 错误处理机制：#[ErrorHandler] 属性的使用
2. 异常类型：Web 相关异常类型
3. 自定义错误处理器：创建和使用
4. 错误响应：统一错误响应格式
5. 开发环境：错误页面和调试信息

**测试文档 (testing.md) 应包含：**
1. 测试 Web 控制器：使用 PHPUnit 测试控制器
2. 模拟请求：创建模拟的 HTTP 请求
3. 断言响应：验证响应内容和状态码
4. 测试中间件：验证中间件行为
5. 完整测试示例：用户控制器的完整测试用例

**参考 src/web/view/, src/web/handler/, src/web/exception/ 下的实现**

所有示例代码必须展示完整的用例，如文件上传表单、错误处理流程等。
  </action>
  <verify>
    <automated>grep -c "PhpView\|TwigView" docs/modules/web/views.md | head -1</automated>
    <automated>grep -c "#\[ErrorHandler\]" docs/modules/web/error-handling.md | head -1</automated>
    <automated>grep -c "PHPUnit" docs/modules/web/testing.md | head -1</automated>
  </verify>
  <done>
    - 所有 4 个文档文件创建完成
    - 请求响应文档包含 PSR-7 使用示例
    - 视图文档包含 PhpView 和 TwigView 的使用
    - 错误处理文档包含异常处理示例
    - 测试文档包含完整的测试用例
  </done>
</task>

</tasks>

<verification>
1. 所有文档文件存在于 docs/modules/web/ 目录
2. 每个文档遵循 src/logger/README.md 的结构模式
3. 所有代码示例包含 declare(strict_types=1) 和必要的 use 语句
4. 路由文档包含所有路由属性的使用示例
5. 中间件文档包含所有内置中间件的说明
6. 视图文档包含 PhpView 和 TwigView 的使用
7. 测试文档包含完整的 PHPUnit 测试示例
8. 文档使用中文编写
</verification>

<success_criteria>
- Web 模块文档覆盖了 WEB-01 到 WEB-08 所有需求
- 文档结构清晰，易于导航
- 示例代码完整可运行
- 文档内容与源码实现一致
- 开发者能够根据文档构建完整的 Web 应用
</success_criteria>

<output>
After completion, create `.planning/phases/03-core-modules/03-01-SUMMARY.md`
</output>
