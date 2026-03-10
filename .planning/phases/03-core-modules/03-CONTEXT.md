# Phase 3: 核心模块文档 - Context

**Gathered:** 2026-03-03
**Status:** Ready for planning

## Phase Boundary

为 Web 框架、依赖注入、RPC 三个核心模块编写完整的使用文档和示例代码，确保开发者能够使用这些模块构建实际应用。这是**模块文档内容编写**阶段。

## Implementation Decisions

### Web 框架模块文档
- **路由定义**: #[GetMapping], #[PostMapping] 等路由属性的使用
- **控制器创建**: 控制器类的设计模式和最佳实践
- **中间件系统**: 中间件的创建、注册和使用方式
- **请求处理**: 请求对象的使用、参数获取、文件上传
- **响应生成**: 响应格式、JSON 返回、视图渲染
- **视图集成**: PHP 和 Twig 模板引擎的使用
- **错误处理**: 异常处理、错误页面、错误响应
- **测试用例**: Web 模块的测试示例

### 依赖注入模块文档
- **容器配置**: config.php 和 container.php 的详细配置
- **组件扫描**: #[Component] 属性的使用和扫描规则
- **Bean 定义**: #[Configuration] 和 #[Bean] 的使用
- **依赖注入模式**: 构造函数注入、Setter 注入等模式
- **作用域管理**: 单例、请求作用域等
- **高级特性**: 懒加载、别名、装饰器
- **测试用例**: DI 模块的测试示例

### RPC 模块模块文档
- **RPC 客户端**: RpcClient 的使用方式
- **传输器选择**: GuzzleHttp、Socket、Swoole 等传输器的选择和配置
- **中间件使用**: 重试、熔断器等中间件
- **服务发现**: 服务发现接口和实现
- **连接池配置**: PooledTransporter 的使用
- **异步支持**: Swoole 协程下的 RPC 调用
- **测试用例**: RPC 模块的测试示例

### 文档结构
每个模块文档包含：
- **概述**: 模块用途和核心功能
- **快速开始**: 最简单的使用示例
- **详细指南**: 各功能的深入说明
- **API 参考**: 公共接口和属性参考
- **最佳实践**: 推荐的使用模式
- **故障排查**: 常见问题和解决方案

### 示例代码风格
- **完整可运行**: 所有示例代码都可以直接运行
- **逐步递进**: 从简单到复杂的示例序列
- **注释详细**: 关键代码都有解释性注释
- **实际场景**: 基于真实使用场景的示例

### Claude's Discretion
- 示例代码的命名和复杂度
- 是否包含性能相关的说明
- 图表和流程图的样式
- 是否包含"不推荐"的反模式示例

## Specific Ideas

- 使用与 `src/logger/README.md` 相同的文档结构
- 为每个模块创建一个完整的示例应用
- 使用代码对比展示"传统方式" vs "Kuiper 方式"
- 在适当位置添加性能提示和安全警告

## Existing Code Insights

### Reusable Assets
- `src/web/`: Web 框架源代码，可作为 API 文档基础
- `src/di/`: DI 容器源代码
- `src/rpc/`: RPC 框架源代码
- `demo/`: 示例应用，展示各模块的基本用法
- `tests/web/`, `tests/di/`, `tests/rpc/`: 现有测试用例
- `.planning/codebase/ARCHITECTURE.md`: 架构分析，了解模块关系

### Established Patterns
- **属性配置**: 所有模块使用 PHP 8 Attribute 配置
- **PSR 标准**: Web 模块遵循 PSR-7 (HTTP)、PSR-11 (容器)
- **中间件模式**: Web 和 RPC 都支持中间件链

### Integration Points
- `docs/modules/web/`: Web 模块文档目录
- `docs/modules/di/`: DI 模块文档目录
- `docs/modules/rpc/`: RPC 模块文档目录
- 文档测试框架：确保示例代码有对应测试

## Deferred Ideas

None — discussion stayed within phase scope.

---

*Phase: 03-core-modules*
*Context gathered: 2026-03-03*
