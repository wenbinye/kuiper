# PLAN-01-01: 搭建 VitePress 站点和中文 i18n 配置

**创建日期:** 2026-03-03
**状态:** 待执行
**Wave:** 1 (可并行执行)

---

## Frontmatter

```yaml
wave: 1
depends_on: []
files_modified:
  - docs/.vitepress/config.ts
  - docs/.vitepress/config/sidebar.ts
  - docs/.vitepress/config/nav.ts
  - docs/index.md
  - docs/guide/index.md
  - docs/guide/getting-started.md
  - docs/guide/installation.md
  - docs/guide/project-structure.md
  - package.json
  - package-lock.json
  - .gitignore
autonomous: true
```

---

## Requirements

本计划满足以下需求:
- **DOCS-INFRA-01**: 建立模块化 Markdown 文档结构，与代码结构对应
- **DOCS-INFRA-02**: 集成 VitePress 静态站点生成工具
- **DOCS-INFRA-04**: 配置中文 i18n 支持
- **DOCS-INFRA-05**: 实现文档搜索和导航功能

---

## Goal

建立一个完整的 VitePress 文档站点，包含中文配置、导航结构和搜索功能，使开发者能够访问和浏览中文文档。

---

## Success Criteria

### 验收标准

1. **本地开发环境可用**
   - 运行 `npm run docs:dev` 后能访问 http://localhost:5173
   - 文档站点显示中文内容
   - 导航栏和侧边栏正常显示

2. **中文配置正确**
   - VitePress 配置文件中 `lang` 设置为 `zh-CN`
   - 搜索功能支持中文
   - 日期和格式本地化为中文

3. **导航结构完整**
   - 顶部导航栏包含: 快速入门、核心概念、模块文档、API 参考
   - 侧边栏导航按模块组织
   - 面包屑导航正常工作

4. **文档构建成功**
   - 运行 `npm run docs:build` 生成静态文件
   - 构建输出到 `docs/.vitepress/dist` 目录
   - 无构建错误或警告

### 目标向后验证 (must_haves)

- [ ] VitePress 配置文件存在且包含中文配置
- [ ] package.json 包含 VitePress 依赖和脚本命令
- [ ] docs/ 目录结构按模块组织（guide/、concepts/、modules/、api/）
- [ ] 至少创建 4 个初始文档文件（首页、快速入门、安装、项目结构）
- [ ] 搜索功能已配置并支持中文
- [ ] 顶部导航和侧边栏导航已配置

---

## Tasks

### Task 1: 初始化 VitePress 项目

**描述:** 安装 VitePress 依赖并初始化项目结构

**步骤:**

1. 在项目根目录创建 `package.json` 文件:
```json
{
  "name": "kuiper-docs",
  "version": "1.0.0",
  "description": "Kuiper Framework Documentation",
  "scripts": {
    "docs:dev": "vitepress dev docs",
    "docs:build": "vitepress build docs",
    "docs:preview": "vitepress preview docs"
  },
  "devDependencies": {
    "vitepress": "^1.6.4"
  }
}
```

2. 运行 `npm install` 安装依赖

3. 更新 `.gitignore` 添加:
```
node_modules/
docs/.vitepress/cache/
docs/.vitepress/dist/
```

**验证:**
- `node_modules/` 目录存在
- `vitepress` 包已安装
- 运行 `npm run docs:dev` 能启动开发服务器

---

### Task 2: 创建 VitePress 配置文件

**描述:** 配置 VitePress 的主配置文件，包含中文支持、主题和导航

**步骤:**

1. 创建 `docs/.vitepress/config.ts` 文件:

```typescript
import { defineConfig } from 'vitepress'

export default defineConfig({
  // 站点配置
  title: 'Kuiper Framework',
  description: '现代化的 PHP 微服务框架',
  lang: 'zh-CN',
  base: '/',

  // 主题配置
  themeConfig: {
    // 导航栏
    nav: [
      { text: '快速入门', link: '/guide/getting-started' },
      { text: '核心概念', link: '/concepts/dependency-injection' },
      { text: '模块文档', items: [
        { text: '依赖注入', link: '/modules/di/' },
        { text: 'Web 框架', link: '/modules/web/' },
        { text: 'RPC 框架', link: '/modules/rpc/' },
        { text: '缓存', link: '/modules/cache/' },
        { text: '日志', link: '/modules/logger/' },
      ]},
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
            { text: '项目结构', link: '/guide/project-structure' },
          ]
        }
      ],
      '/concepts/': [
        {
          text: '核心概念',
          items: [
            { text: '依赖注入', link: '/concepts/dependency-injection' },
            { text: '属性系统', link: '/concepts/attributes' },
            { text: '应用生命周期', link: '/concepts/application-lifecycle' },
            { text: '配置系统', link: '/concepts/configuration' },
          ]
        }
      ],
      '/modules/di/': [
        { text: '概述', link: '/modules/di/' },
        { text: '容器配置', link: '/modules/di/container' },
        { text: '组件扫描', link: '/modules/di/component-scan' },
        { text: 'Bean 定义', link: '/modules/di/bean-definition' },
      ],
      '/modules/web/': [
        { text: '概述', link: '/modules/web/' },
        { text: '路由定义', link: '/modules/web/routing' },
        { text: '控制器', link: '/modules/web/controller' },
        { text: '中间件', link: '/modules/web/middleware' },
      ],
    },

    // 搜索配置
    search: {
      provider: 'local',
      options: {
        locales: {
          zh: {
            translations: {
              button: {
                buttonText: '搜索文档',
                buttonAriaLabel: '搜索文档'
              },
              modal: {
                noResultsText: '无法找到相关结果',
                resetButtonTitle: '清除查询条件',
                footer: {
                  selectText: '选择',
                  navigateText: '切换',
                  closeText: '关闭'
                }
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
    ],

    // 页脚
    footer: {
      message: '基于 MIT 许可发布',
      copyright: 'Copyright © 2019-present Kuiper Framework'
    }
  },

  // Markdown 配置
  markdown: {
    lineNumbers: true,
    config: (md) => {
      // 可以添加 markdown-it 插件
    }
  }
})
```

2. 创建 `docs/.vitepress/config/` 目录用于模块化配置:
   - `sidebar.ts`: 侧边栏配置（可从主配置中分离）
   - `nav.ts`: 导航栏配置（可从主配置中分离）

**验证:**
- 配置文件 TypeScript 语法正确
- 运行 `npm run docs:dev` 服务器正常启动
- 访问 http://localhost:5173 显示站点

---

### Task 3: 创建文档目录结构

**描述:** 按照模块化组织创建文档目录结构

**步骤:**

1. 创建完整的目录结构:

```bash
docs/
├── .vitepress/              # VitePress 配置
│   ├── config.ts           # 主配置文件
│   └── config/             # 分模块配置
│       ├── sidebar.ts      # 侧边栏导航
│       └── nav.ts          # 顶部导航
├── guide/                  # 快速入门指南
│   ├── index.md           # 快速入门首页
│   ├── getting-started.md # 开始使用
│   ├── installation.md    # 安装指南
│   └── project-structure.md # 项目结构
├── concepts/               # 核心概念
│   ├── dependency-injection.md
│   ├── attributes.md
│   ├── application-lifecycle.md
│   └── configuration.md
├── modules/                # 模块文档
│   ├── di/
│   │   ├── index.md
│   │   ├── container.md
│   │   ├── component-scan.md
│   │   └── bean-definition.md
│   ├── web/
│   │   ├── index.md
│   │   ├── routing.md
│   │   ├── controller.md
│   │   └── middleware.md
│   ├── rpc/
│   │   ├── index.md
│   │   ├── client.md
│   │   ├── transporter.md
│   │   └── middleware.md
│   ├── cache/
│   │   └── index.md
│   └── logger/
│       └── index.md
├── api/                    # API 参考
│   ├── attributes.md
│   └── interfaces.md
├── best-practices/         # 最佳实践
├── troubleshooting/        # 故障排查
└── index.md               # 站点首页
```

2. 创建所有目录（包括空文件作为占位符）:

```bash
mkdir -p docs/.vitepress/config
mkdir -p docs/guide docs/concepts
mkdir -p docs/modules/{di,web,rpc,cache,logger,reflection,swoole}
mkdir -p docs/api docs/best-practices docs/troubleshooting
```

**验证:**
- 所有目录已创建
- 目录结构与代码模块对应
- 符合渐进式文档路径（快速入门 → 核心概念 → 模块详解）

---

### Task 4: 创建首页和初始文档

**描述:** 创建站点首页和快速入门文档

**步骤:**

1. 创建 `docs/index.md` 首页:

```markdown
---
layout: home

hero:
  name: Kuiper Framework
  text: 现代化的 PHP 微服务框架
  tagline: 类似 Spring Boot 的开发体验，基于 PHP 8+ 属性和 PSR 标准
  actions:
    - theme: brand
      text: 快速开始
      link: /guide/getting-started
    - theme: alt
      text: 查看文档
      link: /guide/installation

features:
  - icon: ⚡️
    title: 依赖注入
    details: 基于 PHP-DI 容器，支持组件扫描和属性配置
  - icon: 🎯
    title: Web 框架
    details: 基于 Slim 4，提供路由、控制器、中间件和视图支持
  - icon: 🔌
    title: RPC 通信
    details: 灵活的传输层，支持 HTTP、TCP 和 Swoole 协程
  - icon: 💾
    title: 缓存系统
    details: PSR-6/PSR-16 兼容，支持多级缓存和 Redis
  - icon: 📝
    title: 日志组件
    details: 基于 Monolog，支持层次化配置和 Swoole 协程
  - icon: 🚀
    title: Swoole 集成
    details: 连接池、协程支持，高性能异步操作
---

## 为什么选择 Kuiper？

- **PHP 8.1+**: 使用最新 PHP 特性，包括属性、只读属性、联合类型
- **PSR 标准**: 遵循 PSR-3（日志）、PSR-6/PSR-16（缓存）、PSR-7（HTTP）、PSR-11（容器）
- **属性配置**: 使用 PHP 8 Attribute 声明式配置，类似 Spring Boot
- **灵活扩展**: 模块化设计，按需使用各个组件

## 快速开始

\`\`\`bash
# 通过 Composer 安装
composer create-project kuiper/app my-app

# 启动内置服务器
cd my-app
php -S localhost:8000 -t public
\`\`\`

## 文档导航

- [快速入门](/guide/getting-started) - 10 分钟上手 Kuiper
- [核心概念](/concepts/dependency-injection) - 理解框架核心原理
- [模块文档](/modules/di/) - 各模块详细使用指南
```

2. 创建 `docs/guide/getting-started.md`:

```markdown
# 快速开始

欢迎使用 Kuiper 框架！本指南将帮助您快速创建第一个 Kuiper 应用。

## 环境要求

- PHP 8.1 或更高版本
- Composer 2.x
- （可选）Swoole 扩展（用于高性能异步操作）

## 创建项目

使用 Composer 创建新项目：

\`\`\`bash
composer create-project kuiper/app my-app
cd my-app
\`\`\`

## 项目结构

\`\`\`
my-app/
├── src/                    # 应用源代码
│   ├── Application.php    # 应用入口
│   ├── config.php         # 应用配置
│   └── container.php      # 容器配置
├── public/                # 公开目录
│   └── index.php         # 前端控制器
├── logs/                  # 日志目录
├── vendor/               # Composer 依赖
└── composer.json         # Composer 配置
\`\`\`

## 运行应用

### 使用 PHP 内置服务器

\`\`\`bash
php -S localhost:8000 -t public
\`\`\`

访问 http://localhost:8000 查看应用。

### 使用 Swoole（推荐用于生产环境）

\`\`\`bash
php bin/swoole-server.php
\`\`\`

## 下一步

- [安装指南](/guide/installation) - 详细的安装说明
- [项目结构](/guide/project-structure) - 了解项目组织方式
- [核心概念](/concepts/dependency-injection) - 理解框架原理
```

3. 创建 `docs/guide/installation.md`:

```markdown
# 安装指南

## 系统要求

### PHP 版本

- **最低版本**: PHP 8.1
- **推荐版本**: PHP 8.2 或更高

### 必需扩展

- `json`: 用于配置解析
- `mbstring`: 用于字符串处理
- `reflection`: 用于依赖注入

### 可选扩展

- `swoole`: 用于高性能服务器和协程支持
- `redis`: 用于 Redis 缓存

## 通过 Composer 安装

### 创建新项目

\`\`\`bash
composer create-project kuiper/app my-app
\`\`\`

### 添加到现有项目

\`\`\`bash
composer require kuiper/kuiper
\`\`\`

## 验证安装

创建一个测试文件验证安装：

\`\`\`php
<?php
require __DIR__ . '/vendor/autoload.php';

use kuiper\di\ContainerBuilder;

$container = ContainerBuilder::build();
echo "Kuiper Framework 安装成功！\\n";
\`\`\`

运行：

\`\`\`bash
php test.php
\`\`\`

## 开发环境

### 推荐的开发工具

- **PHPStorm**: 强大的 PHP IDE
- **VS Code**: 轻量级编辑器，配合 PHP 扩展
- **Xdebug**: 调试工具

### 配置开发环境

1. 启用错误显示：

\`\`\`php
// 在开发环境下
ini_set('display_errors', '1');
error_reporting(E_ALL);
\`\`\`

2. 配置自动加载：

\`\`\`bash
composer dump-autoload
\`\`\`

## 生产环境

### 性能优化

1. 使用 opcache 加速 PHP
2. 使用 Swoole 作为服务器
3. 配置 Redis 缓存

### 安全建议

1. 禁用错误显示
2. 使用环境变量管理敏感配置
3. 定期更新依赖

## 下一步

- [快速开始](/guide/getting-started) - 创建第一个应用
- [项目结构](/guide/project-structure) - 了解项目组织
```

4. 创建 `docs/guide/project-structure.md`:

```markdown
# 项目结构

Kuiper 应用遵循标准的 PHP 项目结构。

## 标准目录结构

\`\`\`
my-app/
├── src/                        # 应用源代码
│   ├── Application.php        # 应用入口类
│   ├── config.php             # 应用配置文件
│   ├── container.php          # 容器配置文件
│   ├── attributes/            # 组件类目录
│   │   └── AppConfiguration.php
│   ├── controller/            # 控制器目录
│   ├── service/               # 服务类目录
│   └── repository/            # 仓储类目录
├── public/                     # 公开目录
│   ├── index.php             # 前端控制器
│   └── .htaccess             # Apache 重写规则
├── config/                     # 配置文件目录
├── logs/                      # 日志目录
│   ├── app.log               # 应用日志
│   └── error.log             # 错误日志
├── tests/                     # 测试目录
│   └── TestCase.php          # 测试基类
├── vendor/                    # Composer 依赖
├── .env                       # 环境变量
├── .env.example              # 环境变量示例
├── .gitignore                # Git 忽略文件
├── composer.json              # Composer 配置
└── phpunit.xml               # PHPUnit 配置
\`\`\`

## 核心文件说明

### Application.php

应用入口类，负责初始化应用：

\`\`\`php
<?php
use kuiper\Application;

$app = Application::create();
$app->run();
\`\`\`

### config.php

应用配置文件，包含数据库、缓存、日志等配置：

\`\`\`php
<?php
return [
    'application' => [
        'name' => env('APP_NAME', 'my-app'),
        'debug' => env('APP_DEBUG', false),
        // 更多配置...
    ],
];
\`\`\`

### container.php

容器配置文件，定义组件扫描和配置类：

\`\`\`php
<?php
return [
    'component_scan' => [
        'App\\attributes',
    ],
    'configuration' => [
        AppConfiguration::class,
    ],
];
\`\`\`

## 目录组织建议

### 按功能分层

\`\`\`
src/
├── controller/      # 控制器层
├── service/         # 业务逻辑层
├── repository/      # 数据访问层
├── model/           # 数据模型
└── dto/             # 数据传输对象
\`\`\`

### 按模块分组

对于大型应用，可以按业务模块分组：

\`\`\`
src/
├── User/
│   ├── UserController.php
│   ├── UserService.php
│   └── UserRepository.php
├── Order/
│   ├── OrderController.php
│   ├── OrderService.php
│   └── OrderRepository.php
\`\`\`

## 配置文件

### 环境变量

使用 `.env` 文件管理环境特定配置：

\`\`\`bash
APP_NAME=my-app
APP_ENV=dev
APP_DEBUG=true
LOGGING_PATH=logs
\`\`\`

### 测试配置

在 `phpunit.xml` 中配置测试环境：

\`\`\`xml
<phpunit>
    <testsuites>
        <testsuite name="unit">
            <directory>tests</directory>
        </testsuite>
    </testsuites>
</phpunit>
\`\`\`

## 下一步

- [快速开始](/guide/getting-started) - 创建应用
- [核心概念](/concepts/dependency-injection) - 理解框架原理
```

**验证:**
- 首页显示正常
- 快速入门文档包含 3 个文件
- 所有文档使用中文编写
- 代码示例使用正确的语法高亮

---

## 执行顺序

1. **Task 1** (初始化 VitePress 项目) → 创建 package.json，安装依赖
2. **Task 2** (创建配置文件) → 配置 VitePress
3. **Task 3** (创建目录结构) → 建立文档目录
4. **Task 4** (创建首页和文档) → 编写初始内容

**并行机会:** Task 3 和 Task 4 可以部分并行（目录创建后可开始编写文档）

---

## 验证步骤

### 本地验证

1. 安装依赖:
\`\`\`bash
npm install
\`\`\`

2. 启动开发服务器:
\`\`\`bash
npm run docs:dev
\`\`\`

3. 访问 http://localhost:5173 验证:
- 首页显示正确的中文内容
- 顶部导航栏显示所有菜单项
- 侧边栏导航正常工作
- 搜索功能可用（按 / 键）

### 构建验证

1. 构建静态文件:
\`\`\`bash
npm run docs:build
\`\`\`

2. 检查输出:
\`\`\`bash
ls -la docs/.vitepress/dist/
\`\`\`

3. 预览构建结果:
\`\`\`bash
npm run docs:preview
\`\`\`

---

## 风险和注意事项

1. **Node.js 版本**: 确保使用 Node.js 18+，否则 VitePress 可能无法正常工作
2. **TypeScript**: 如果本地没有 TypeScript，VitePress 会自动处理
3. **路径配置**: 如果部署到子路径，需要调整 `base` 配置
4. **中文搜索**: 确保搜索本地化配置正确，否则中文搜索不工作

---

## 参考资源

- [VitePress 官方文档](https://vitepress.dev/)
- [VitePress 中文文档](https://vitepress.dev/zh/guide/)
- [Vue 2 迁移到 VitePress](https://vitepress.dev/guide/migration-from-vuepress)

---

*计划创建: 2026-03-03*
*预估时间: 2-3 小时*
