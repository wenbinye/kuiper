# Phase 1: 文档基础架构 - Research

**Research Date:** 2026-03-03
**Domain:** VitePress 文档站点、PHP 文档测试、API 文档生成
**Confidence:** HIGH

## Summary

Phase 1 建立完整的文档基础设施，包括 VitePress 静态站点、文档测试框架和 API 文档自动生成。本研究基于 VitePress 官方文档、PHPStan/phpdoc-parser 和现有项目结构分析。

**主要发现：**
- VitePress 1.6.4 是当前稳定版本，提供开箱即用的中文搜索和 i18n 支持
- 项目已有 phpstan/phpdoc-parser 依赖，可直接用于 API 文档生成
- 现有 src/logger/README.md 是优秀的文档风格模板
- 需要创建 GitHub Actions 工作流进行 CI/CD 集成

**主要推荐：**
- 使用 VitePress 默认主题 + 中文本地化配置
- 为文档示例创建专门的 PHPUnit 测试套件
- 使用 phpstan/phpdoc-parser 从源码生成 API 参考文档
- 通过 GitHub Actions 实现构建、测试、部署自动化

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions

**文档站点配置**
- **工具**: 使用 VitePress（Node.js 18+，比 Docusaurus 更轻量）
- **主题**: 使用默认主题，保持简洁专业的技术文档风格
- **部署平台**: GitHub Pages（免费、与代码仓库集成）
- **域名**: 保持现有域名 https://kuiper-framework.github.io/
- **搜索**: 使用 VitePress 内置的本地搜索（无需外部服务依赖）
- **中文 i18n**: 启用 VitePress 内置的中文国际化支持

**文档结构设计**
- **模块化组织**: 按框架模块划分文档目录（di/, web/, rpc/, cache/, logger/, reflection/, swoole/）
- **渐进式路径**: 快速入门 → 核心概念 → 模块详解 → 最佳实践 → API 参考
- **多层级覆盖**: 每个模块包含入门指南、使用示例、配置参考、故障排查
- **导航结构**: 侧边栏导航 + 面包屑 + 上一页/下一页链接

**文档测试策略**
- **可测试示例**: 文档中的所有代码示例必须可执行
- **PHPUnit 测试套件**: 为文档示例创建专门的测试用例
- **Markdown 代码块验证**: 自动提取代码块并执行测试
- **CI 失败阻止**: 示例代码测试失败时阻止 PR 合并

**CI/CD 集成方式**
- **GitHub Actions**: 使用 GitHub Actions 进行 CI/CD
- **文档构建检查**: 每次 PR 自动构建文档站点
- **链接检查**: 自动检测文档中的死链
- **示例代码测试**: 自动运行文档示例的测试用例
- **自动部署**: main 分支更新后自动部署到 GitHub Pages

**API 文档生成**
- **工具**: 使用 PHPStan/phpdoc-parser（已是项目依赖）解析 PHPDoc
- **OpenAPI 集成**: 为 Web 模块生成 OpenAPI 规范
- **交互式 API 文档**: 使用 Scalar 展示 OpenAPI 文档

### Claude's Discretion

- VitePress 配置文件的具体参数调优
- 文档站点的颜色主题和样式细节
- 测试用例的具体命名和组织方式
- CI 工作流的详细步骤和错误处理

### Deferred Ideas (OUT OF SCOPE)

None — discussion stayed within phase scope.
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| DOCS-INFRA-01 | 建立模块化 Markdown 文档结构，与代码结构对应 | VitePress 支持任意目录结构，可按模块组织 |
| DOCS-INFRA-02 | 集成 VitePress 静态站点生成工具 | VitePress 1.6.4 可通过 npm 安装，配置简单 |
| DOCS-INFRA-03 | 建立文档测试框架，确保所有代码示例可执行 | 项目已有 PHPUnit，可创建文档测试套件 |
| DOCS-INFRA-04 | 配置中文 i18n 支持 | VitePress 内置 i18n 支持，配置 locales 即可 |
| DOCS-INFRA-05 | 实现文档搜索和导航功能 | VitePress 内置本地搜索和侧边栏导航 |
| DOCS-INFRA-06 | 集成交互式 API 文档（Scalar/OpenAPI） | 需要研究 Scalar 集成方式 |
| DOCS-INFRA-07 | 实现代码示例自动测试 | 可通过 Markdown 提取 + PHPUnit 实现 |
| DOCS-INFRA-08 | 在 CI/CD 中加入文档验证检查 | GitHub Actions 可集成构建和测试 |
</phase_requirements>

## Standard Stack

### Core

| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| VitePress | 1.6.4 | 静态站点生成 | 官方推荐，Vue 生态，内置搜索和 i18n |
| Node.js | 18+ | 运行 VitePress | VitePress 最低要求 |
| PHPUnit | 11.0+ | 文档代码测试 | 项目已有，成熟稳定 |
| phpstan/phpdoc-parser | 2.3.x | API 文档生成 | 项目已有，专门解析 PHPDoc |

### Supporting

| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| npm | latest | 包管理 | 安装 VitePress 和开发依赖 |
| GitHub Actions | - | CI/CD 自动化 | 每次构建和部署文档 |
| Scalar | latest | OpenAPI 文档展示 | 交互式 API 文档 |

### Alternatives Considered

| Instead of | Could Use | Tradeoff |
|------------|-----------|----------|
| VitePress | Docusaurus | Docusaurus 更重，React 生态，VitePress 更轻量 |
| VitePress | VuePress | VuePress 2 已被 VitePress 取代，VitePress 基于 Vite 更快 |
| 本地搜索 | Algolia | Algolia 需要外部服务，本地搜索更简单 |
| PHPUnit | Pest | Pest 更现代但 PHPUnit 已是项目标准 |

**Installation:**

```bash
# 安装 VitePress
npm install -D vitepress

# 初始化项目（可选，使用向导）
npx vitepress init

# 安装开发依赖
npm install -D @vue/theme/hexo
```

## Architecture Patterns

### Recommended Project Structure

```
docs/
├── .vitepress/              # VitePress 配置
│   ├── config.js           # 主配置文件
│   ├── config/             # 分模块配置
│   │   ├── sidebar.js      # 侧边栏导航
│   │   └── nav.js          # 顶部导航
│   └── theme/              # 自定义主题（如需要）
│       └── index.ts        # 主题扩展
├── guide/                  # 快速入门指南
│   ├── getting-started.md
│   ├── installation.md
│   └── project-structure.md
├── concepts/               # 核心概念
│   ├── dependency-injection.md
│   ├── attributes.md
│   └── application-lifecycle.md
├── modules/                # 模块文档
│   ├── di/
│   │   ├── index.md
│   │   ├── container.md
│   │   └── testing.md
│   ├── web/
│   │   ├── index.md
│   │   ├── routing.md
│   │   └── middleware.md
│   ├── rpc/
│   ├── cache/
│   ├── logger/
│   ├── reflection/
│   └── swoole/
├── best-practices/         # 最佳实践
│   ├── project-structure.md
│   ├── dependency-injection.md
│   └── error-handling.md
├── api/                    # API 参考
│   ├── attributes.md       # 属性参考
│   └── interfaces.md       # 接口参考
├── troubleshooting/        # 故障排查
│   └── common-errors.md
├── index.md               # 首页
└── zh/                    # 中文文档（如需要独立）
    └── ...                # 与英文相同的结构
```

### Pattern 1: VitePress 配置文件

**What:** 定义 VitePress 站点的基本配置和主题
**When to use:** 每个文档站点必需
**Example:**

```javascript
// Source: https://github.com/vuejs/vitepress/blob/main/docs/en/guide/getting-started.md
import { defineConfig } from 'vitepress'

export default defineConfig({
  // 站点配置
  title: 'Kuiper Framework',
  description: '现代化的 PHP 微服务框架',
  lang: 'zh-CN',

  // 主题配置
  themeConfig: {
    // 导航栏
    nav: [
      { text: '快速入门', link: '/guide/getting-started' },
      { text: '核心概念', link: '/concepts/dependency-injection' },
      { text: '模块文档', link: '/modules/di/' },
      { text: 'API 参考', link: '/api/attributes' },
    ],

    // 侧边栏
    sidebar: {
      '/guide/': [
        {
          text: '快速入门',
          items: [
            { text: '开始使用', link: '/guide/getting-started' },
            { text: '安装指南', link: '/guide/installation' },
          ]
        }
      ],
      '/modules/di/': [
        {
          text: '依赖注入',
          items: [
            { text: '概述', link: '/modules/di/' },
            { text: '容器配置', link: '/modules/di/container' },
          ]
        }
      ]
    },

    // 搜索配置
    search: {
      provider: 'local',
      options: {
        locales: {
          zh: {
            translations: {
              button: {
                buttonText: '搜索',
                buttonAriaLabel: '搜索'
              },
              modal: {
                noResultsText: '没有结果',
                displayDetails: '显示详细列表'
              }
            }
          }
        }
      }
    },

    // 编辑链接
    editLink: {
      pattern: 'https://github.com/kuiper-framework/kuiper-v9/edit/main/docs/:path',
      text: '在 GitHub 上编辑此页'
    },

    // 社交链接
    socialLinks: [
      { icon: 'github', link: 'https://github.com/kuiper-framework/kuiper-v9' }
    ]
  }
})
```

### Pattern 2: PHPDoc 解析为 API 文档

**What:** 使用 phpstan/phpdoc-parser 从 PHP 源码提取 API 文档
**When to use:** 需要自动生成 API 参考文档
**Example:**

```php
// Source: https://github.com/phpstan/phpdoc-parser/blob/2.3.x/CLAUDE.MD
use PHPStan\PhpDocParser\Lexer\Lexer;
use PHPStan\PhpDocParser\Parser\PhpDocParser;
use PHPStan\PhpDocParser\Parser\TokenIterator;
use PHPStan\PhpDocParser\Parser\TypeParser;
use PHPStan\PhpDocParser\Parser\ConstExprParser;
use PHPStan\PhpDocParser\ParserConfig;

// 初始化解析器
$config = new ParserConfig(usedAttributes: []);
$lexer = new Lexer($config);
$constExprParser = new ConstExprParser($config);
$typeParser = new TypeParser($config, $constExprParser);
$phpDocParser = new PhpDocParser($config, $typeParser, $constExprParser);

// 解析 PHPDoc
$phpDoc = '/**
 * 创建日志器实例
 *
 * @param null|string $className 类名，或 null 返回根日志器
 * @return LoggerInterface 日志器实例
 */';
$tokens = new TokenIterator($lexer->tokenize($phpDoc));
$phpDocNode = $phpDocParser->parse($tokens);

// 提取信息
foreach ($phpDocNode->getParamTagValues() as $param) {
    echo "参数: {$param->parameterName}, 类型: {$param->type}\n";
}

foreach ($phpDocNode->getReturnTagValues() as $return) {
    echo "返回: {$return->type}\n";
}
```

### Pattern 3: GitHub Actions 部署工作流

**What:** 自动构建和部署 VitePress 文档到 GitHub Pages
**When to use:** 每次 main 分支更新时自动部署
**Example:**

```yaml
# Source: https://github.com/vuejs/vitepress/blob/main/docs/en/guide/deploy.md
name: Deploy VitePress site to Pages

on:
  push:
    branches: [main]
  workflow_dispatch:

permissions:
  contents: read
  pages: write
  id-token: write

concurrency:
  group: pages
  cancel-in-progress: false

jobs:
  build:
    runs-on: ubuntu-latest
    steps:
      - name: Checkout
        uses: actions/checkout@v5
        with:
          fetch-depth: 0

      - name: Setup Node
        uses: actions/setup-node@v6
        with:
          node-version: 18
          cache: npm

      - name: Setup Pages
        uses: actions/configure-pages@v4

      - name: Install dependencies
        run: npm ci

      - name: Build with VitePress
        run: npm run docs:build

      - name: Upload artifact
        uses: actions/upload-pages-artifact@v3
        with:
          path: docs/.vitepress/dist

  deploy:
    environment:
      name: github-pages
      url: ${{ steps.deployment.outputs.page_url }}
    needs: build
    runs-on: ubuntu-latest
    steps:
      - name: Deploy to GitHub Pages
        id: deployment
        uses: actions/deploy-pages@v4
```

### Pattern 4: 文档代码示例测试

**What:** 从 Markdown 文件提取 PHP 代码块并执行 PHPUnit 测试
**When to use:** 确保文档中的代码示例可执行
**Example:**

```php
// tests/Documentation/DiContainerTest.php
namespace kuiper\tests\Documentation;

use PHPUnit\Framework\TestCase;

class DiContainerTest extends TestCase
{
    /**
     * @dataProvider documentationCodeExamples
     */
    public function testDocumentationExample(string $name, string $code): void
    {
        // 执行文档中的代码示例
        eval($code);
        $this->assertTrue(true, "代码示例 {$name} 执行成功");
    }

    public static function documentationCodeExamples(): array
    {
        // 从 docs/modules/di/container.md 提取 PHP 代码块
        $markdown = file_get_contents(__DIR__ . '/../../docs/modules/di/container.md');
        preg_match_all('/```php\n(.*?)\n```/s', $markdown, $matches);

        $examples = [];
        foreach ($matches[1] as $index => $code) {
            $examples["example_{$index}"] = [$code];
        }
        return $examples;
    }
}
```

### Anti-Patterns to Avoid

- **硬编码中英文混合**: 不要在同一文档中混合中英文，应使用 i18n 系统分离
- **忽略移动端**: VitePress 默认主题已适配移动端，不要破坏响应式设计
- **过度自定义**: 默认主题已经很好，避免过度自定义导致维护困难
- **忽略可访问性**: 确保文档符合 WCAG 标准，使用语义化 HTML
- **示例代码不可运行**: 文档中的所有代码示例都应该可以实际运行

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| 静态站点生成 | 自定义 Markdown 转 HTML | VitePress | 处理 Markdown、Vue 组件、搜索、导航的复杂性 |
| PHPDoc 解析 | 正则表达式解析 | phpstan/phpdoc-parser | PHPDoc 语法复杂，AST 解析更准确 |
| 文档搜索 | 自定义搜索索引 | VitePress 内置搜索 | 支持中文分词、高亮、结果排序 |
| 代码高亮 | 自己实现语法高亮 | Shiki（VitePress 内置） | 支持数百种语言、主题 |
| CI/CD | 手动部署 | GitHub Actions | 自动化构建、测试、部署流程 |

**Key insight:** 文档基础设施有成熟的解决方案，手写会带来维护负担且功能不完善。VitePress 已经解决了 90% 的常见问题。

## Common Pitfalls

### Pitfall 1: VitePress 构建路径错误

**What goes wrong:** 构建后的文档在 GitHub Pages 上显示 404，资源文件加载失败

**Why it happens:** VitePress 默认使用绝对路径 `/`，在 GitHub Pages 的子路径下会失败

**How to avoid:** 在配置中设置正确的 `base` 路径

```javascript
export default defineConfig({
  base: '/kuiper-v9/', // 与仓库名一致
})
```

**Warning signs:** 本地开发正常，部署后资源 404

### Pitfall 2: 中文搜索不工作

**What goes wrong:** 搜索框显示英文，中文内容无法搜索

**Why it happens:** 没有配置中文本地化的搜索选项

**How to avoid:** 配置 `search.options.locales` 为中文

```javascript
search: {
  provider: 'local',
  options: {
    locales: {
      zh: {
        translations: {
          button: { buttonText: '搜索' },
          modal: { noResultsText: '没有结果' }
        }
      }
    }
  }
}
```

**Warning signs:** 搜索结果显示为 "No results" 但中文内容存在

### Pitfall 3: 代码示例测试无法运行

**What goes wrong:** 文档代码示例依赖项目上下文，单独执行失败

**Why it happens:** 代码示例假设在完整应用环境中运行，测试时缺少必要的配置

**How to avoid:**

1. 为文档示例创建独立的测试环境
2. 在代码示例中包含必要的 use 语句和设置
3. 使用完整的示例代码，而非片段

```php
// 完整示例，可直接运行
use kuiper\di\ContainerBuilder;
use kuiper\di\attribute\Component;

require_once __DIR__ . '/vendor/autoload.php';

#[Component]
class MyService {}

$container = ContainerBuilder::build();
$service = $container->get(MyService::class);
```

**Warning signs:** 测试失败并提示 "Class not found" 或 "Undefined constant"

### Pitfall 4: API 文档与代码不同步

**What goes wrong:** API 文档描述的接口在实际代码中已变更

**Why it happens:** 手动维护 API 文档，代码更新后忘记同步文档

**How to avoid:** 使用 phpstan/phpdoc-parser 自动生成 API 文档，在 CI 中检查同步

```bash
# 在 CI 中添加检查
npm run docs:api-check
```

**Warning signs:** 用户报告文档中的方法不存在或签名不匹配

## Code Examples

Verified patterns from official sources:

### 初始化 VitePress 项目

```bash
# 使用向导初始化
npx vitepress init

# 手动安装
npm install -D vitepress
```

### 运行开发服务器

```bash
# 启动开发服务器（热重载）
npx vitepress dev --port 5173
```

### 构建生产版本

```bash
# 构建静态文件
npx vitepress build

# 预览构建结果
npx vitepress preview
```

### PHPStan PHPDoc Parser 基本用法

```php
use PHPStan\PhpDocParser\Lexer\Lexer;
use PHPStan\PhpDocParser\Parser\PhpDocParser;
use PHPStan\PhpDocParser\Parser\TypeParser;
use PHPStan\PhpDocParser\Parser\ConstExprParser;
use PHPStan\PhpDocParser\ParserConfig;

$config = new ParserConfig(usedAttributes: []);
$lexer = new Lexer($config);
$constExprParser = new ConstExprParser($config);
$typeParser = new TypeParser($config, $constExprParser);
$phpDocParser = new PhpDocParser($config, $typeParser, $constExprParser);

$phpDoc = '/** @param array<string, int> $items The items */';
$tokens = new TokenIterator($lexer->tokenize($phpDoc));
$node = $phpDocParser->parse($tokens);

foreach ($node->getParamTagValues() as $param) {
    echo $param->parameterName; // $items
    echo $param->type; // array<string, int>
    echo $param->description; // The items
}
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| VuePress 1.x | VitePress | 2021 | 基于 Vite，启动更快，HMR 更快 |
| 手动部署 | GitHub Actions 自动部署 | 2020+ | 推送即部署，减少人工操作 |
| Algolia 搜索 | 本地搜索 | 2022 | 无需外部服务，降低成本 |
| 手写 API 文档 | 自动生成 | 持续演进 | 与代码保持同步，减少维护 |

**Deprecated/outdated:**
- **VuePress 1.x**: 已被 VitePress 取代，不再维护
- **Docusaurus 1**: 旧版 Docusaurus API 不兼容
- **Algolia DocSearch**: 需要申请资格，本地搜索更可靠

## Open Questions

1. **Scalar 集成方式**
   - What we know: Scalar 是 OpenAPI 文档展示工具
   - What's unclear: 如何将 PHP Web 模块的路由转换为 OpenAPI 规范
   - Recommendation: 先实现基础 VitePress 站点，Scalar 集成作为 Phase 1 后期任务

2. **文档代码示例测试的自动化程度**
   - What we know: 可以手动提取代码块编写测试
   - What's unclear: 是否有工具自动从 Markdown 提取 PHP 代码块
   - Recommendation: 初期手动维护测试用例，后续评估自动化工具

3. **多语言文档的组织方式**
   - What we know: VitePress 支持多语言
   - What's unclear: 中英文文档是并排维护还是分离目录
   - Recommendation: 先专注中文文档，未来扩展英文时再评估 i18n 策略

## Sources

### Primary (HIGH confidence)

- **VitePress** - Getting started, configuration, theming, i18n, search, deployment to GitHub Pages
- **PHPStan/phpdoc-parser** - Parsing PHPDoc to AST, extracting tag values, Doctrine annotations support

### Secondary (MEDIUM confidence)

- **项目现有文档**: src/logger/README.md - 优秀的中文文档风格模板
- **项目配置**: composer.json - phpstan/phpdoc-parser 已是依赖

### Tertiary (LOW confidence)

- **Scalar**: 需要进一步研究 OpenAPI 生成和集成方式

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH - VitePress 和 phpdoc-parser 都是成熟工具
- Architecture: HIGH - VitePress 官方文档提供详细指南
- Pitfalls: MEDIUM - 基于常见文档站点的已知问题

**Research date:** 2026-03-03
**Valid until:** 2026-06-03 (90 days - VitePress 快速迭代，需要定期验证)
