# 文档技术栈研究

**项目:** Kuiper PHP 微服务框架文档完善项目
**研究日期:** 2026-03-03
**置信度:** HIGH

## 推荐技术栈

### 核心文档工具

| 技术 | 版本 | 用途 | 推荐理由 |
|------|------|------|----------|
| **VitePress** | 1.0+ | 静态文档站点生成器 | 轻量快速、Markdown 优先、完美支持中文 i18n、配置简单、零学习曲线 |
| **Markdown** | - | 主要文档格式 | 项目已有偏好、版本控制友好、易于协作、后期可转换为静态站点 |
| **PHPStan/phpdoc-parser** | ^5.3.0 | PHPDoc 解析生成 API 文档 | 框架已依赖、可自动从源码提取 API 文档、保证文档与代码同步 |

### API 文档工具

| 技术 | 版本 | 用途 | 推荐理由 |
|------|------|------|----------|
| **Scalar** | 最新版 | OpenAPI/Swagger 交互式文档 | 现代化 UI、开源免费、完美支持 OpenAPI 3.x、可与 PHP 库集成 |
| **cebe/php-openapi** | ^2.0 | PHP OpenAPI 读写库 | 纯 PHP 实现、支持 OpenAPI 3.0.x、可用于生成 API 规范 |

### 辅助工具

| 工具 | 版本 | 用途 | 使用场景 |
|------|------|------|----------|
| **Node.js** | 18+ | VitePress 运行时 | 文档站点构建和预览 |
| **npm/pnpm** | 最新 | 包管理器 | 安装 VitePress 依赖 |
| **PHP-CS-Fixer** | 已有 | 代码示例格式化 | 确保文档中的代码示例符合框架编码规范 |

## 安装

```bash
# 安装 VitePress（Node.js 项目）
npm add -D vitepress@next
# 或使用 pnpm
pnpm add -D vitepress@next

# 初始化 VitePress 项目
npx vitepress init

# 安装 PHP OpenAPI 库（用于 API 文档）
composer require cebe/php-openapi
```

## 备选方案对比

| 推荐方案 | 备选方案 | 何时使用备选方案 |
|----------|----------|------------------|
| **VitePress** | Docusaurus | 需要大量 React 交互组件、团队熟悉 React、需要 MDX 高级功能 |
| **VitePress** | MkDocs | 需要 Python 生态、团队已使用 MkDocs、需要特定 MkDocs 插件 |
| **Scalar** | Swagger UI | 需要完全自定义 UI、有特殊 Swagger UI 扩展需求 |
| **Scalar** | Redoc | 需要 Redoc 的三栏布局、团队已熟悉 Redoc |

## 不推荐使用

| 避免使用 | 原因 | 推荐替代 |
|----------|------|----------|
| **Docusaurus** | 需要 Node.js 20+（要求较高）、基于 React（学习曲线陡峭）、MDX 格式增加复杂度 | **VitePress** - 更轻量、纯 Markdown、配置简单 |
| **MkDocs** | 需要 Python 环境、PHP 项目引入 Python 增加技术栈复杂度 | **VitePress** - 统一使用 Node.js生态 |
| **phpDocumentor** | 生成的是传统 HTML 文档、样式老旧、不适合现代文档网站 | **PHPStan/phpdoc-parser + VitePress** - 灵活控制样式 |
| **GitBook** | 商业产品、有使用限制、不如开源方案灵活 | **VitePress** - 完全开源、无限制 |
| **VuePress** | 已停止维护（被 VitePress 取代） | **VitePress** - 官方继任者 |

## 不同场景的方案选择

**如果仅需纯 Markdown 文档（推荐起步方案）:**
- 使用 **Markdown + VitePress**
- 因为: 零学习曲线、快速启动、项目已有 Markdown 偏好

**如果需要生成交互式 API 文档:**
- 使用 **Scalar + cebe/php-openapi**
- 因为: 现代化 UI、OpenAPI 标准、可从 PHP 注解生成规范

**如果需要从源码自动生成 API 参考:**
- 使用 **PHPStan/phpdoc-parser + 自定义脚本**
- 因为: 框架已依赖、可解析 PHPDoc、可集成到 CI/CD

**如果团队熟悉 React:**
- 使用 **Docusaurus**
- 因为: 丰富的 React 组件生态、强大的插件系统、成熟稳定

## 版本兼容性

| 包 A | 兼容版本 | 注意事项 |
|------|----------|----------|
| Node.js | 18.0+ | VitePress 的最低要求（低于 Docusaurus 的 20.0+） |
| VitePress | 1.0+ | 当前主版本，支持最新特性 |
| PHPStan/phpdoc-parser | ^5.3.0 | Kuiper 框架已使用此版本 |
| cebe/php-openapi | ^2.0 | 支持 OpenAPI 3.0.x |

## 中文支持配置

### VitePress i18n 配置示例

```typescript
// .vitepress/config.ts
import { defineConfig } from 'vitepress'

export default defineConfig({
  // ...
  locales: {
    root: {
      label: '简体中文',
      lang: 'zh-CN'
    },
    en: {
      label: 'English',
      lang: 'en',
      link: '/en/'
    }
  },
  themeConfig: {
    // ...
    sidebar: {
      '/': [
        { text: '快速开始', link: '/guide/getting-started' },
        { text: '核心概念', link: '/guide/core-concepts' }
      ],
      '/en/': [
        { text: 'Getting Started', link: '/en/guide/getting-started' }
      ]
    }
  }
})
```

### 中文搜索配置

```typescript
themeConfig: {
  search: {
    provider: 'local',
    options: {
      locales: {
        root: {
          translations: {
            button: {
              buttonText: '搜索文档',
              buttonAriaLabel: '搜索'
            },
            modal: {
              noResultsText: '无法找到相关结果',
              displayDetails: '显示详细列表'
            }
          }
        }
      }
    }
  }
}
```

### 自定义容器标签（中文）

```typescript
markdown: {
  container: {
    tipLabel: '提示',
    warningLabel: '警告',
    dangerLabel: '危险',
    infoLabel: '信息',
    detailsLabel: '详细信息'
  }
}
```

## 信息来源

- **/vuejs/vitepress** — VitePress 安装、配置、i18n、Markdown 处理
- **/facebook/docusaurus** — Docusaurus 功能对比（作为备选方案研究）
- **/mkdocs/mkdocs** — MkDocs 功能对比（作为备选方案研究）
- **/scalar/scalar** — Scalar API 文档工具
- **/cebe/php-openapi** — PHP OpenAPI 库
- **/phpstan/phpdoc-parser** — PHPDoc 解析器

---

*栈研究: Kuiper PHP 微服务框架文档项目*
*研究日期: 2026-03-03*
