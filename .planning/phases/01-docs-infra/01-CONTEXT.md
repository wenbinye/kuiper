# Phase 1: 文档基础架构 - Context

**Gathered:** 2026-03-03
**Status:** Ready for planning

## Phase Boundary

建立完整的文档基础设施，包括 VitePress 静态文档站点、文档结构组织、代码示例测试框架、CI/CD 文档验证流程、API 文档自动生成。这个阶段的交付成果是后续所有文档工作的基础平台。

## Implementation Decisions

### 文档站点配置
- **工具**: 使用 VitePress（Node.js 18+，比 Docusaurus 更轻量）
- **主题**: 使用默认主题，保持简洁专业的技术文档风格
- **部署平台**: GitHub Pages（免费、与代码仓库集成）
- **域名**: 保持现有域名 https://kuiper-framework.github.io/
- **搜索**: 使用 VitePress 内置的本地搜索（无需外部服务依赖）
- **中文 i18n**: 启用 VitePress 内置的中文国际化支持

### 文档结构设计
- **模块化组织**: 按框架模块划分文档目录（di/, web/, rpc/, cache/, logger/, reflection/, swoole/）
- **渐进式路径**: 快速入门 → 核心概念 → 模块详解 → 最佳实践 → API 参考
- **多层级覆盖**: 每个模块包含入门指南、使用示例、配置参考、故障排查
- **导航结构**: 侧边栏导航 + 面包屑 + 上一页/下一页链接

### 文档测试策略
- **可测试示例**: 文档中的所有代码示例必须可执行
- **PHPUnit 测试套件**: 为文档示例创建专门的测试用例
- **Markdown 代码块验证**: 自动提取代码块并执行测试
- **CI 失败阻止**: 示例代码测试失败时阻止 PR 合并

### CI/CD 集成方式
- **GitHub Actions**: 使用 GitHub Actions 进行 CI/CD
- **文档构建检查**: 每次 PR 自动构建文档站点
- **链接检查**: 自动检测文档中的死链
- **示例代码测试**: 自动运行文档示例的测试用例
- **自动部署**: main 分支更新后自动部署到 GitHub Pages

### API 文档生成
- **工具**: 使用 PHPStan/phpdoc-parser（已是项目依赖）解析 PHPDoc
- **OpenAPI 集成**: 为 Web 模块生成 OpenAPI 规范
- **交互式 API 文档**: 使用 Scalar 展示 OpenAPI 文档

### Claude's Discretion
- VitePress 配置文件的具体参数调优
- 文档站点的颜色主题和样式细节
- 测试用例的具体命名和组织方式
- CI 工作流的详细步骤和错误处理

## Specific Ideas

参考现有 `src/logger/README.md` 的文档风格：
- 中文撰写
- 特性列表（✅ 符号）
- 快速开始代码示例
- 详细配置说明
- 高级功能解释
- API 参考
- 最佳实践
- 故障排查
- 外部链接（PSR 标准、相关库文档）

## Existing Code Insights

### Reusable Assets
- `.planning/codebase/*.md`: 已有的框架分析文档，可直接作为文档内容基础
- `src/logger/README.md`: 优秀的文档风格模板，可复用到其他模块
- `demo/`: 示例应用代码，可作为文档中的实际例子
- `tests/`: 现有测试用例，展示框架使用方式

### Established Patterns
- **PHP 8.1+ 代码风格**: 所有代码示例使用 declare(strict_types=1)
- **属性注解**: 框架大量使用 PHP 8 Attribute（#[Component], #[Configuration] 等）
- **PSR 标准**: 遵循 PSR-3（日志）、PSR-6/PSR-16（缓存）、PSR-7（HTTP）等
- **Symfony Console**: 控制台命令使用 #[AsCommand] 属性

### Integration Points
- **GitHub Pages**: 部署目标（域名已存在）
- **GitHub Actions**: 需要创建 `.github/workflows/` 目录配置 CI/CD
- **Composer**: 项目使用 Composer 管理依赖
- **PHP-CS-Fixer**: 代码格式化工具（.php-cs-fixer.dist.php 已配置）

## Deferred Ideas

None — discussion stayed within phase scope.

---

*Phase: 01-docs-infra*
*Context gathered: 2026-03-03*
