# Phase 2: 快速入门和核心概念 - Research

**Researched:** 2026-03-03
**Domain:** 技术文档编写（PHP 框架快速入门和核心概念）
**Confidence:** HIGH

## Summary

Phase 2 是内容编写阶段，目标是在 10 分钟内让新用户能够运行第一个 Kuiper 应用并建立框架心智模型。研究显示这是一个**渐进式学习路径**的设计任务，需要将复杂的技术概念分解为易于理解的层次。

基于对现有代码库和文档的分析，Phase 2 的关键成功因素是：
1. **安装指南的完整性** - 确保用户能够顺利安装框架
2. **Hello World 示例的可运行性** - 提供完整的、可验证的示例代码
3. **核心概念的层次化解释** - 从"是什么"到"为什么"再到"怎么用"
4. **代码示例的质量** - 所有示例必须可复制粘贴运行

**主要发现：**
- 项目已有 VitePress 文档基础设施（Phase 1 完成）
- `demo/` 目录提供了可参考的示例应用结构
- `src/logger/README.md` 展示了优秀的文档风格模式
- 现有文档模板（`getting-started.md`、`installation.md`）已创建但内容不完整

**主要建议：** 采用"渐进式披露"原则，先让用户成功运行简单示例，再逐步引入复杂概念。

<user_constraints>
## 用户约束（来自 CONTEXT.md）

### 已锁定决策

**内容结构设计：**
- 渐进式学习路径：安装 → Hello World → 项目结构 → 核心概念
- 10分钟目标：快速入门教程应让用户在 10 分钟内看到运行结果
- 多层级内容：每个概念包含"是什么"、"为什么"、"怎么用"三个层次
- 可视化辅助：使用图表、代码高亮、注释增强理解

**安装指南：**
- 前置条件清晰：PHP 8.1+, Composer 2.x
- 多种安装方式：Composer 创建项目、添加到现有项目
- 验证步骤：提供安装验证的测试代码
- 常见问题：收录安装过程中的常见错误和解决方案

**快速入门教程：**
- Hello World 示例：简单可运行的 Web 应用
- 分步指导：每一步都有清晰的说明和预期结果
- 代码解释：每段代码都有注释说明其作用
- 下一步指引：快速入门后的学习路径

**核心概念文档：**
- 依赖注入 (DI)：容器的作用和优势，#[Component]、#[Configuration]、#[Bean] 属性的使用，组件扫描机制，依赖注入的模式和最佳实践
- 属性系统：PHP 8 Attribute 的介绍，框架提供的属性类型，属性与反射的关系
- 应用生命周期：应用启动流程，请求处理流程，容器构建过程
- 配置系统：config.php 和 container.php 的作用，环境变量的使用，配置的优先级和覆盖规则

**内容风格：**
- 中文撰写：所有文档使用中文
- 新手友好：避免过度专业术语，或提供术语解释
- 代码示例完整：所有示例代码可复制粘贴运行
- 视觉层次：使用标题、列表、代码块、注意框等增强可读性

### Claude 自由裁量

- 概念解释的具体深度和方式
- 代码示例的命名和复杂度
- 图表的样式和呈现方式
- 是否包含类比和比喻来解释抽象概念

### 延迟的想法（超出范围）

无 — 讨论保持在阶段范围内。
</user_constraints>

<phase_requirements>
## 阶段需求

| ID | 描述 | 研究支持 |
|----|------|----------|
| QUICK-01 | 提供安装指南（Composer、环境要求） | 现有 `installation.md` 模板，需填充完整的前置条件、安装方式、验证步骤和常见问题 |
| QUICK-02 | 提供第一个 Hello World 示例 | 基于 `demo/src/IndexController.php` 的简单 Web 控制器示例 |
| QUICK-03 | 提供项目结构说明 | 现有 `project-structure.md` 和 `.planning/codebase/STRUCTURE.md` 可作为基础 |
| QUICK-04 | 提供常用配置示例 | 基于 `demo/src/config.php` 和 `demo/src/container.php` 的实际配置 |
| QUICK-05 | 提供开发环境设置指南 | 包含开发工具推荐、错误显示配置、自动加载配置 |
| CONCEPT-01 | 解释依赖注入容器原理 | 基于 `src/di/` 模块和 PHP-DI 容器实现 |
| CONCEPT-02 | 解释属性系统（#[Component]、#[Configuration]、#[Bean]） | 基于 `src/di/attribute/` 的实际属性定义 |
| CONCEPT-03 | 解释应用生命周期 | 基于 `demo/public/index.php` 的启动流程和容器构建过程 |
| CONCEPT-04 | 解释配置系统工作原理 | 基于 `src/di/ContainerBuilder.php` 的配置加载机制 |
| CONCEPT-05 | 解释 PSR 标准集成 | 基于框架遵循的 PSR-3、PSR-6、PSR-7、PSR-11、PSR-14、PSR-15 标准 |
</phase_requirements>

## 标准技术栈

### 核心
| 技术 | 版本 | 用途 | 为什么使用 |
|------|------|------|-----------|
| VitePress | 最新 | 文档站点生成器 | Phase 1 已建立的文档基础设施，支持中文 i18n |
| Markdown | - | 文档格式 | 简单易写，支持代码高亮和图表 |
| PHP 8.1+ | 8.1+ | 框架运行环境 | 框架最低要求，支持 Attribute 特性 |

### 支持工具
| 工具 | 版本 | 用途 | 使用场景 |
|------|------|------|----------|
| Composer | 2.x | 依赖管理 | 安装框架和管理项目依赖 |
| PHP内置服务器 | - | 开发测试 | 快速验证应用运行 |
| PHP-CS-Fixer | 最新 | 代码格式化 | 确保代码示例符合编码规范 |

### 替代方案考虑
| 代替 | 可用 | 权衡 |
|------------|-----------|----------|
| Swoole 服务器 | PHP 内置服务器 | Swoole 更适合生产环境，但内置服务器更简单快速 |

**安装方式：**
```bash
# 文档站点已在 Phase 1 设置完成
cd docs
npm install
npm run dev
```

## 架构模式

### 推荐的文档项目结构

```
docs/
├── guide/                    # 快速入门指南
│   ├── getting-started.md    # 快速开始（需完善）
│   ├── installation.md       # 安装指南（需完善）
│   └── project-structure.md  # 项目结构（已完整）
├── concepts/                 # 核心概念
│   ├── dependency-injection.md   # 依赖注入（需编写）
│   ├── attributes.md             # 属性系统（需编写）
│   ├── application-lifecycle.md  # 应用生命周期（需编写）
│   └── configuration.md          # 配置系统（需编写）
└── .vitepress/              # VitePress 配置（已完成）
```

### 模式 1：渐进式学习路径
**是什么：** 从简单到复杂的知识递进方式
**何时使用：** 所有快速入门和概念文档
**示例：**
```markdown
# 快速开始

## 第一步：安装框架
[简单的安装命令]

## 第二步：创建第一个应用
[Hello World 示例]

## 第三步：理解项目结构
[项目结构说明]

## 下一步
[学习路径指引]
```

### 模式 2：三层概念解释
**是什么：** 每个概念包含"是什么"、"为什么"、"怎么用"三个层次
**何时使用：** 所有核心概念文档
**示例：**
```markdown
## 依赖注入

### 是什么
[简洁的定义]

### 为什么使用
[解决的问题和带来的好处]

### 怎么使用
[具体的代码示例和步骤]
```

### 模式 3：完整可运行示例
**是什么：** 所有代码示例都可以直接复制粘贴运行
**何时使用：** 所有代码示例
**示例：**
```php
<?php
use kuiper\di\attribute\Component;

#[Component]
class UserService
{
    public function greet(): string
    {
        return "Hello from UserService!";
    }
}
```

### 反模式避免
- **不完整的代码片段：** 应提供完整的可运行代码
- **过度专业的术语：** 首次出现时应提供简单解释
- **缺少验证步骤：** 每个操作都应有验证方法
- **线性单一路径：** 应提供多种安装和使用方式

## 不要手工构建

| 问题 | 不要构建 | 使用替代 | 原因 |
|------|----------|----------|------|
| 文档站点 | 自定义静态站点生成器 | VitePress（Phase 1 已配置） | 已有完整的中文支持和搜索功能 |
| 代码示例测试 | 手动运行和验证 | Phase 1 的文档测试框架 | 自动化确保示例代码不腐烂 |
| API 文档生成 | 手动编写 API 参考 | Phase 1 的 Scalar 集成 | 自动从源码生成，保持同步 |
| 图表绘制 | 文字描述 | Mermaid 图表（VitePress 支持） | 可视化更直观 |

**关键洞察：** Phase 1 已建立完整的文档基础设施，Phase 2 应专注于内容编写而非工具构建。

## 常见陷阱

### 陷阱 1：假设读者有 PHP 8 特性知识
**问题出在哪里：** 直接使用 Attribute、构造器属性提升等特性而不解释
**为什么会发生：** 作者熟悉这些特性，忽略了新手可能不了解
**如何避免：** 对 PHP 8.1+ 特性提供简短说明或链接到相关文档
**警告信号：** 代码示例包含 8.1+ 特性但没有注释说明

### 陷阱 2：示例代码与实际代码不同步
**问题出在哪里：** 文档中的示例代码无法在实际项目中运行
**为什么会发生：** 示例代码没有经过实际测试
**如何避免：** 使用 Phase 1 建立的文档测试框架验证所有示例
**警告信号：** 示例代码与 `demo/` 目录中的实际代码不一致

### 陷阱 3：概念解释过于抽象
**问题出在哪里：** 大量理论说明而缺乏实际代码示例
**为什么会发生：** 作者理解概念但忘记了学习过程
**如何避免：** 每个概念都提供完整的代码示例和运行结果
**警告信号：** 概念说明超过 3 段还没有出现代码示例

### 陷阱 4：缺少故障排查指引
**问题出在哪里：** 用户遇到错误时不知道如何解决
**为什么会发生：** 文档只关注"成功路径"
**如何避免：** 在安装和快速入门中添加"常见问题"部分
**警告信号：** 文档中没有提及任何可能的错误情况

## 代码示例

基于源码分析验证的模式：

### 安装验证代码
```php
<?php
require __DIR__ . '/vendor/autoload.php';

use kuiper\di\ContainerBuilder;

$container = ContainerBuilder::build();
echo "Kuiper Framework 安装成功！\n";
```

### Hello World 控制器
```php
<?php

namespace kuiper\demo;

use kuiper\web\attribute\Controller;
use kuiper\web\attribute\GetMapping;
use kuiper\web\controller\AbstractController;
use kuiper\di\attribute\Component;

#[Controller]
#[Component]
class HelloController extends AbstractController
{
    #[GetMapping("/")]
    public function index(): void
    {
        $this->getResponse()->getBody()->write("Hello, Kuiper!\n");
    }
}
```

### 配置类示例
```php
<?php

use kuiper\di\attribute\Configuration;
use kuiper\di\attribute\Bean;

#[Configuration]
class AppConfiguration
{
    #[Bean]
    public function myService(): MyService
    {
        return new MyService();
    }
}
```

### 容器配置
```php
<?php

return [
    'component_scan' => [
        'App\\attributes',
    ],
    'configuration' => [
        AppConfiguration::class,
    ],
];
```

## 状态

| 旧方法 | 当前方法 | 更改时间 | 影响 |
|--------|----------|----------|------|
| DocBlock 注解 | PHP 8 Attribute | PHP 8.0 (2020) | 框架使用 #[Attribute] 语法而非 @注解 |
| 手动依赖注入 | 容器自动装配 | PHP 5.x 时代 | 框架使用 PHP-DI 实现自动依赖注入 |

**已弃用/过时：**
- DocBlock 注解：框架不再使用 `@Component` 等注释风格，改用 `#[Component]` 属性

## 开放问题

1. **Hello World 示例的复杂度**
   - 已知：`demo/src/IndexController.php` 提供了基础示例
   - 不明确：是否需要更简单的示例（如仅输出文本）
   - 建议：保持 `IndexController.php` 的复杂度，但添加详细注释

2. **概念文档的深度**
   - 已知：需要解释依赖注入、属性系统、应用生命周期、配置系统
   - 不明确：每个概念应该多深入（是否包含源码分析）
   - 建议：聚焦使用层面，避免过度深入实现细节

## 验证架构

### 测试框架
| 属性 | 值 |
|----------|-------|
| 框架 | 文档测试框架（Phase 1 建立） |
| 配置文件 | `.planning/codebase/TESTING.md` |
| 快速运行命令 | `npm run test:docs`（需要在 Phase 1 中配置） |
| 完整套件命令 | `npm run test:docs:all` |

### 阶段需求 → 测试映射
| 需求 ID | 行为 | 测试类型 | 自动化命令 | 文件存在？ |
|--------|----------|-----------|-------------------|-------------|
| QUICK-01 | 安装指南包含所有必需步骤 | 手动验证 | - | ✅ docs/guide/installation.md |
| QUICK-02 | Hello World 示例可运行 | 集成测试 | `cd demo && php -S localhost:8000 -t public` | ✅ demo/src/IndexController.php |
| QUICK-03 | 项目结构文档准确 | 文档检查 | 检查目录结构一致性 | ✅ docs/guide/project-structure.md |
| QUICK-04 | 配置示例可工作 | 集成测试 | `cd demo && php bin/console.php` | ✅ demo/src/config.php |
| QUICK-05 | 开发环境设置完整 | 手动验证 | - | ✅ docs/guide/installation.md |
| CONCEPT-01 | DI 解释准确且可验证 | 概念检查 | 代码示例可运行 | ❌ 需创建 docs/concepts/dependency-injection.md |
| CONCEPT-02 | 属性系统解释清晰 | 概念检查 | 代码示例可运行 | ❌ 需创建 docs/concepts/attributes.md |
| CONCEPT-03 | 生命周期流程准确 | 概念检查 | 流程图验证 | ❌ 需创建 docs/concepts/application-lifecycle.md |
| CONCEPT-04 | 配置系统解释完整 | 概念检查 | 配置示例可工作 | ❌ 需创建 docs/concepts/configuration.md |
| CONCEPT-05 | PSR 标准说明正确 | 概念检查 | 标准引用验证 | ❌ 需创建相关概念文档 |

### 抽样率
- **每次任务提交：** 运行相关的文档测试命令
- **每次合并：** 完整的文档测试套件
- **阶段门控：** 在 `/gsd:verify-work` 前完整测试套件通过

### Wave 0 差距
- [ ] `docs/concepts/dependency-injection.md` — 涵盖 CONCEPT-01
- [ ] `docs/concepts/attributes.md` — 涵盖 CONCEPT-02
- [ ] `docs/concepts/application-lifecycle.md` — 涵盖 CONCEPT-03
- [ ] `docs/concepts/configuration.md` — 涵盖 CONCEPT-04
- [ ] PSR 标准说明内容 — 可整合到各概念文档中

*(差距说明：核心概念文档模板已创建但内容为空或极简，需要完整编写)*

## 信息来源

### 主要（高置信度）
- `/home/yewenbin/work/kuiper/kuiper-v9/CLAUDE.md` - 项目概述和架构说明
- `/home/yewenbin/work/kuiper/kuiper-v9/src/di/attribute/` - DI 属性定义源码
- `/home/yewenbin/work/kuiper/kuiper-v9/demo/` - 实际可运行的示例应用
- `/home/yewenbin/work/kuiper/kuiper-v9/src/logger/README.md` - 优秀的文档风格参考
- `/home/yewenbin/work/kuiper/kuiper-v9/.planning/codebase/` - 架构、结构、规范等分析文档

### 次要（中置信度）
- `/home/yewenbin/work/kuiper/kuiper-v9/docs/guide/` - 现有快速入门文档模板
- PHP 8 Attribute 官方文档 - 属性系统语法和用法
- PHP-DI 文档 - 底层容器实现参考

### 第三级（低置信度）
- Web 搜索结果（如需要） - 用于验证最佳实践和常见模式

## 元数据

**置信度细分：**
- 标准技术栈：高 - 基于 Phase 1 建立的 VitePress 基础设施和项目实际使用
- 架构模式：高 - 基于现有代码库分析（`demo/`、`src/di/`、`src/logger/`）
- 陷阱：高 - 基于技术文档编写的常见问题和项目特定背景

**研究日期：** 2026-03-03
**有效期至：** 2026-04-02（30天 - 稳定的文档写作模式）

## 附录：关键代码参考

### 应用启动流程（来自 demo/public/index.php）
```php
<?php
use kuiper\Application;
use Psr\Http\Server\RequestHandlerInterface;

if (!defined('APP_PATH')) {
    function createContainer(): \Psr\Container\ContainerInterface
    {
        return Application::create([
            'application' => [
                'config_file' => APP_PATH . '/demo/src/config.php',
                'container_config' => APP_PATH . '/demo/src/container.php',
            ]
        ])->getContainer();
    }

    define('APP_PATH', dirname(__DIR__, 2));
    require_once APP_PATH . '/vendor/autoload_runtime.php';
}

return function () {
    return createContainer()->get(RequestHandlerInterface::class);
};
```

### 属性定义（来自源码分析）
- `#[Component]` - 标记为组件类
- `#[Configuration]` - 标记为配置类（继承自 Component）
- `#[Bean]` - 标记配置类中的 Bean 定义方法
- `#[Controller]` - 标记 Web 控制器
- `#[GetMapping("/path")]` - 定义 GET 路由

### 容器配置结构（来自 demo/src/container.php）
```php
<?php

return [
    'component_scan' => [
       'kuiper\\demo'
    ],
    'configuration' => [
        \kuiper\logger\LoggerConfiguration::class,
        \kuiper\cache\CacheConfiguration::class,
        \kuiper\console\ConsoleApplicationConfiguration::class,
        \kuiper\web\WebConfiguration::class
    ]
];
```
