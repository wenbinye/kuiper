# 文档架构模式

**领域:** PHP 框架文档系统
**研究日期:** 2026-03-03
**整体置信度:** MEDIUM

## 推荐架构

基于对 Laravel、Symfony、Slim 和 Spring Boot 框架文档结构的研究，为 Kuiper PHP 微服务框架推荐以下文档架构：

### 文档层次结构

```
docs/
├── getting-started/           # 快速入门
│   ├── installation.md        # 安装指南
│   ├── quick-start.md         # 快速开始示例
│   └── project-structure.md   # 项目结构介绍
│
├── concepts/                  # 核心概念
│   ├── dependency-injection/  # 依赖注入概念
│   ├── attributes/            # PHP 8 属性系统
│   ├── application-lifecycle/ # 应用生命周期
│   └── configuration/         # 配置系统
│
├── components/                # 核心组件（按模块组织）
│   ├── di/                    # 依赖注入容器
│   ├── web/                   # Web 框架
│   ├── rpc/                   # RPC 通信
│   ├── cache/                 # 缓存系统
│   ├── logger/                # 日志系统
│   ├── reflection/            # 反射工具
│   └── swoole/               # Swoole 集成
│
├── guides/                    # 操作指南
│   ├── creating-controllers.md
│   ├── creating-middlewares.md
│   ├── rpc-clients.md
│   ├── caching-strategies.md
│   └── testing.md
│
├── reference/                 # API 参考
│   ├── attributes/            # 属性参考
│   ├── configuration/         # 配置参考
│   └── api/                   # API 文档（自动生成）
│
├── security/                  # 安全
│   ├── authentication.md
│   ├── authorization.md
│   └── best-practices.md
│
└── deployment/                # 部署
    ├── production-setup.md
    ├── performance.md
    └── monitoring.md
```

### 组件职责

| 文档组件 | 职责 | 沟通对象 | 目标受众 |
|---------|------|----------|---------|
| **getting-started/** | 零基础快速上手 | concepts, guides | PHP 新手开发者 |
| **concepts/** | 框架核心原理 | components, guides | 有经验的开发者 |
| **components/** | 模块详细文档 | guides, reference | 框架深入使用者 |
| **guides/** | 实用操作指南 | components, reference | 实际项目开发者 |
| **reference/** | API 和配置速查 | - | 所有开发者 |
| **security/** | 安全最佳实践 | guides, deployment | 生产环境部署者 |
| **deployment/** | 生产环境部署 | - | 运维和架构师 |

### 代码到文档的映射

| 代码模块 | 文档位置 | 文档类型 |
|---------|---------|---------|
| `src/di/` | `concepts/dependency-injection/`, `components/di/` | 概念 + 组件文档 |
| `src/web/` | `components/web/`, `guides/creating-controllers.md` | 组件 + 指南 |
| `src/rpc/` | `components/rpc/`, `guides/rpc-clients.md` | 组件 + 指南 |
| `src/cache/` | `components/cache/`, `guides/caching-strategies.md` | 组件 + 指南 |
| `src/logger/` | `components/logger/` | 组件文档 |
| `src/reflection/` | `components/reflection/` | 组件文档 |
| `src/swoole/` | `components/swoole/`, `deployment/performance.md` | 组件 + 部署 |
| `demo/` | `getting-started/quick-start.md`, `guides/` | 示例 |

## 遵循的模式

### 模式 1: 渐进式披露
**是什么:** 从简单到复杂的信息组织方式
**何时使用:** 所有文档的总体组织原则
**示例:**
```markdown
1. getting-started/ - 最少步骤让框架运行起来
2. concepts/ - 理解框架如何工作
3. components/ - 深入每个模块
4. guides/ - 解决具体问题
5. reference/ - 详细 API 信息
```

**理由:** 降低新手学习曲线，同时为高级开发者提供深度内容

### 模式 2: 多路径学习
**是什么:** 根据用户背景提供不同的学习路径
**何时使用:** getting-started 和 concepts 部分
**示例:**
```markdown
## 学习路径

### 路径 A: 快速上手（有经验的开发者）
1. quick-start.md
2. attributes.md
3. creating-controllers.md

### 路径 B: 系统学习（新手开发者）
1. installation.md
2. project-structure.md
3. dependency-injection/
4. configuration/
5. creating-controllers.md
```

**理由:** Symfony 采用此模式，满足不同技术水平的受众

### 模式 3: 概念与实现分离
**是什么:** 理论解释与实际操作分开
**何时使用:** components/ 目录
**示例:**
```markdown
# components/di/container.md

## 概念
[DI 容器的原理和作用]

## 使用
```php
#[Component]
class UserService
{
    // ...
}
```

## 配置
[容器配置选项]

## API 参考
[详细方法说明]
```

**理由:** Laravel 和 Spring Boot 都采用这种分离方式

## 避免的反模式

### 反模式 1: 按字母顺序组织文档
**是什么:** 按文件名或标题字母顺序排列文档
**为什么不好:** 破坏学习逻辑，新手无法找到合适的起点
**替代:** 渐进式组织（入门 → 概念 → 组件 → 参考）

### 反模式 2: 概念和 API 混合
**是什么:** 在同一个文档中混合解释原理和 API 列表
**为什么不好:** 信息密度过高，不同需求的读者难以快速定位
**替代:** concepts/ 用于原理，reference/ 用于 API

### 反模式 3: 缺少快速入门路径
**是什么:** 文档直接进入详细概念解释
**为什么不好:** 有经验的开发者无法快速评估框架
**替代:** getting-started/quick-start.md 提供最少步骤的完整示例

## 文档构建顺序

基于依赖关系的建议构建顺序：

### 第一阶段（核心基础）
1. **installation.md** - 无依赖
2. **quick-start.md** - 依赖 installation.md
3. **project-structure.md** - 无依赖
4. **attributes.md** - 依赖 project-structure.md

### 第二阶段（核心概念）
5. **dependency-injection/** - 依赖 attributes.md
6. **application-lifecycle.md** - 依赖 dependency-injection/
7. **configuration/** - 依赖 application-lifecycle.md

### 第三阶段（核心组件 - 按依赖顺序）
8. **components/logger/** - 低依赖
9. **components/cache/** - 低依赖
10. **components/reflection/** - 依赖 di/
11. **components/di/** - 依赖 reflection/
12. **components/web/** - 依赖 di/
13. **components/rpc/** - 依赖 di/, cache/
14. **components/swoole/** - 高依赖，可选

### 第四阶段（实践指南）
15. **guides/** - 依赖对应 components/
16. **security/** - 依赖 guides/
17. **deployment/** - 依赖 security/

### 第五阶段（参考文档）
18. **reference/** - 可并行编写，依赖所有 components/

**构建理由:**
- 第一阶段让用户能快速运行框架
- 第二阶段建立心智模型
- 第三阶段按依赖顺序展开模块
- 第四阶段关注实际应用
- 第五阶段提供详细参考

## 可扩展性考虑

| 关注点 | 初期发布 | 成熟期 |
|--------|---------|-------|
| **文档数量** | 覆盖核心模块 | 扩展到边缘功能 |
| **语言** | 仅中文 | 考虑英文版本 |
| **示例代码** | 基础示例 | 高级模式和反模式 |
| **搜索** | 文档结构导航 | 全文搜索索引 |
| **版本管理** | 单版本 | 多版本文档 |

## 导航流程

### 主导航结构
```markdown
# 侧边栏导航

## 开始
- 安装指南
- 快速开始
- 项目结构

## 核心概念
- 依赖注入
- 属性系统
- 应用生命周期
- 配置系统

## 组件
- 依赖注入
- Web 框架
- RPC 通信
- 缓存系统
- 日志系统
- 反射工具
- Swoole 集成

## 操作指南
- 创建控制器
- 创建中间件
- RPC 客户端
- 缓存策略
- 测试

## 参考
- 属性参考
- 配置参考
- API 文档

## 安全
- 认证
- 授权
- 最佳实践

## 部署
- 生产环境设置
- 性能优化
- 监控
```

### 文档间链接策略
- 概念文档 → 组件文档（"了解详情"链接）
- 组件文档 → 操作指南（"如何使用"链接）
- 指南 → API 参考（"详细 API"链接）
- 所有文档 → 快速开始（"新起点"链接）

## 质量检查清单

**每个文档必须包含:**
- [ ] 清晰的标题和描述
- [ ] 目标受众说明
- [ ] 前置知识要求
- [ ] 可执行的代码示例
- [ ] 相关文档链接
- [ ] 最后更新日期

**组件文档必须包含:**
- [ ] 组件用途说明
- [ ] 核心概念解释
- [ ] 基本使用示例
- [ ] 高级配置选项
- [ ] 常见问题
- [ ] API 链接

**指南文档必须包含:**
- [ ] 问题场景描述
- [ ] 完整解决方案
- [ ] 最佳实践说明
- [ ] 反模式警告
- [ ] 相关资源链接

## 来源

**框架文档研究:**
- Laravel 文档结构分析 (MEDIUM 置信度) - 通过 webReader 获取
- Symfony 文档结构分析 (MEDIUM 置信度) - 通过 webReader 获取
- Slim 文档结构分析 (MEDIUM 置信度) - 通过 webReader 获取
- Spring Boot 文档结构分析 (MEDIUM 置信度) - 通过 webReader 获取

**项目上下文:**
- Kuiper 项目文档 (.planning/PROJECT.md) - 高置信度
- Kuiper 代码结构 (.planning/codebase/STRUCTURE.md) - 高置信度
- Kuiper 架构设计 (.planning/codebase/ARCHITECTURE.md) - 高置信度
- Kuiper 编码规范 (.planning/codebase/CONVENTIONS.md) - 高置信度

**注意:** 由于 WebSearch 工具完全失效，本报告依赖通过 webReader 获取的官方文档内容和项目现有文档。部分行业最佳实践结论基于对主流框架文档结构的分析推断。
