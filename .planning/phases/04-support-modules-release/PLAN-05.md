---
wave: 1
depends_on: []
files_modified:
  - docs/.vitepress/config.ts
  - .planning/REQUIREMENTS.md
autonomous: true
requirements:
  - CACHE-01
  - CACHE-02
  - CACHE-03
  - CACHE-04
  - CACHE-05
  - CACHE-06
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
---

# Phase 4 Plan 05: Gap Closure - VitePress 导航配置和需求状态更新

**Type:** Gap Closure
**Created:** 2026-03-03
**Status:** Ready for execution

## Context

Phase 4 验证发现两个问题阻止阶段目标完全达成：

1. **VitePress 导航配置不完整**
   - cache、reflection、swoole 模块文档已创建但未在侧边栏配置中注册
   - reflection 和 swoole 模块未在顶部导航栏列出

2. **REQUIREMENTS.md 状态未更新**
   - CACHE、BEST、API、TROUBLE、RELEASE 系列需求已完成但仍标记为 Pending

## Goal

修复验证发现的两个问题，确保：
1. 所有支撑模块可通过 VitePress 导航访问
2. REQUIREMENTS.md 正确反映需求完成状态

## must_haves

- [ ] docs/.vitepress/config.ts 包含 cache 模块侧边栏配置
- [ ] docs/.vitepress/config.ts 包含 reflection 模块侧边栏配置和顶部导航
- [ ] docs/.vitepress/config.ts 包含 swoole 模块侧边栏配置和顶部导航
- [ ] REQUIREMENTS.md 中 CACHE-01 到 CACHE-06 状态为 Complete
- [ ] REQUIREMENTS.md 中 BEST-01 到 BEST-05 状态为 Complete
- [ ] REQUIREMENTS.md 中 API-01 到 API-04 状态为 Complete
- [ ] REQUIREMENTS.md 中 TROUBLE-01 到 TROUBLE-04 状态为 Complete
- [ ] REQUIREMENTS.md 中 RELEASE-01 到 RELEASE-04 状态为 Complete

## Tasks

### Task 1: 更新 VitePress 导航配置

**Action:** 在 docs/.vitepress/config.ts 中添加缺失的侧边栏和顶部导航配置

**Current state analysis:**
- 顶部导航栏 "模块文档" 已包含：DI、Web、RPC、Cache、Logger
- 顶部导航栏缺失：Reflection、Swoole
- 侧边栏已配置：/modules/di/、/modules/web/、/modules/rpc/、/modules/logger/
- 侧边栏缺失：/modules/cache/、/modules/reflection/、/modules/swoole/

**Required changes to docs/.vitepress/config.ts:**

1. 在 nav 的 "模块文档" items 数组中添加（在 "日志" 之后）:
```typescript
{ text: '反射', link: '/modules/reflection/' },
{ text: 'Swoole', link: '/modules/swoole/' },
```

2. 在 sidebar 对象中添加 cache 模块侧边栏配置（在 logger 之前）:
```typescript
'/modules/cache/': [
  { text: '概述', link: '/modules/cache/' },
  { text: '配置指南', link: '/modules/cache/configuration' },
  { text: 'PSR 实现', link: '/modules/cache/psr-implementation' },
  { text: '缓存驱动', link: '/modules/cache/cache-drivers' },
  { text: '多级缓存', link: '/modules/cache/multi-level-cache' },
  { text: '测试', link: '/modules/cache/testing' },
],
```

3. 在 sidebar 对象中添加 reflection 模块侧边栏配置:
```typescript
'/modules/reflection/': [
  { text: '概述', link: '/modules/reflection/' },
  { text: '类型解析', link: '/modules/reflection/type-parsing' },
  { text: 'PHPDoc 处理', link: '/modules/reflection/phpdoc-processing' },
  { text: '测试', link: '/modules/reflection/testing' },
],
```

4. 在 sidebar 对象中添加 swoole 模块侧边栏配置:
```typescript
'/modules/swoole/': [
  { text: '概述', link: '/modules/swoole/' },
  { text: '安装配置', link: '/modules/swoole/installation' },
  { text: '协程使用', link: '/modules/swoole/coroutine' },
  { text: '连接池', link: '/modules/swoole/connection-pool' },
  { text: '测试', link: '/modules/swoole/testing' },
],
```

**Verification:**
- 检查 config.ts 语法正确
- 确认所有链接对应实际存在的文档文件

### Task 2: 更新 REQUIREMENTS.md 需求状态

**Action:** 将已完成但未标记的需求状态从 Pending 更新为 Complete

**Requirements to update:**

将以下需求的状态标记从 `- [ ]` 改为 `- [x]`，并将可追溯性表中的状态从 `Pending` 改为 `Complete`：

1. **CACHE 系列 (CACHE-01 到 CACHE-06)** - 行 68-73
   - CACHE-01: 缓存配置指南
   - CACHE-02: PSR-6/PSR-16 接口使用
   - CACHE-03: 多级缓存实现
   - CACHE-04: Redis 集成
   - CACHE-05: 缓存最佳实践
   - CACHE-06: 缓存模块测试用例

2. **BEST 系列 (BEST-01 到 BEST-05)** - 行 98-102
   - BEST-01: 项目结构最佳实践
   - BEST-02: 依赖注入最佳实践
   - BEST-03: 错误处理最佳实践
   - BEST-04: 性能优化建议
   - BEST-05: 安全实践指南

3. **API 系列 (API-01 到 API-04)** - 行 106-109
   - API-01: 属性参考文档
   - API-02: 配置参考文档
   - API-03: 公共 API 接口文档
   - API-04: 异常类型参考

4. **TROUBLE 系列 (TROUBLE-01 到 TROUBLE-04)** - 行 113-116
   - TROUBLE-01: 常见错误和解决方案
   - TROUBLE-02: 调试技巧指南
   - TROUBLE-03: 性能问题诊断
   - TROUBLE-04: 日志分析方法

5. **RELEASE 系列 (RELEASE-01 到 RELEASE-04)** - 行 120-123
   - RELEASE-01: 建立发布检查清单
   - RELEASE-02: 文档完整性验证
   - RELEASE-03: 示例代码可运行验证
   - RELEASE-04: 多层级内容验证

**Verification:**
- 确认所有 22 个需求状态已正确更新
- 可追溯性表中的状态与需求列表一致

## Verification Criteria

执行完成后，以下验证应全部通过：

1. **VitePress 配置验证**
   - [ ] `npm run docs:dev` 启动无错误
   - [ ] 顶部导航栏包含 7 个模块链接（DI、Web、RPC、Cache、Logger、Reflection、Swoole）
   - [ ] /modules/cache/ 页面有完整侧边栏（6 个链接）
   - [ ] /modules/reflection/ 页面有完整侧边栏（4 个链接）
   - [ ] /modules/swoole/ 页面有完整侧边栏（5 个链接）

2. **REQUIREMENTS.md 验证**
   - [ ] CACHE-01 到 CACHE-06 标记为 `[x]`
   - [ ] BEST-01 到 BEST-05 标记为 `[x]`
   - [ ] API-01 到 API-04 标记为 `[x]`
   - [ ] TROUBLE-01 到 TROUBLE-04 标记为 `[x]`
   - [ ] RELEASE-01 到 RELEASE-04 标记为 `[x]`
   - [ ] 可追溯性表中对应行状态为 "Complete"

## Dependencies

无外部依赖，两个任务可并行执行。

## Estimated Effort

- Task 1: 5 分钟（配置文件编辑）
- Task 2: 5 分钟（需求文件编辑）
- Total: ~10 分钟
