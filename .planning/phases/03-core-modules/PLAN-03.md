---
phase: 03-core-modules
plan: 03
type: execute
wave: 1
depends_on: []
files_modified:
  - docs/modules/rpc/index.md
  - docs/modules/rpc/client.md
  - docs/modules/rpc/transporters.md
  - docs/modules/rpc/middleware.md
  - docs/modules/rpc/service-discovery.md
  - docs/modules/rpc/connection-pool.md
  - docs/modules/rpc/swoole-integration.md
  - docs/modules/rpc/testing.md
autonomous: true
requirements:
  - RPC-01
  - RPC-02
  - RPC-03
  - RPC-04
  - RPC-05
  - RPC-06

must_haves:
  truths:
    - "开发者可以查看 RPC 模块文档了解客户端使用方法"
    - "开发者可以查看 RPC 模块文档了解传输器选择和配置"
    - "开发者可以查看 RPC 模块文档了解中间件使用"
    - "开发者可以查看 RPC 模块文档了解服务发现集成"
    - "开发者可以查看 RPC 模块文档了解连接池配置"
    - "开发者可以查看 RPC 模块文档了解 Swoole 集成"
    - "开发者可以查看 RPC 模块文档了解测试方法"
  artifacts:
    - path: "docs/modules/rpc/index.md"
      provides: "RPC 模块概述文档"
      min_lines: 100
    - path: "docs/modules/rpc/client.md"
      provides: "RPC 客户端使用指南"
      min_lines: 200
    - path: "docs/modules/rpc/transporters.md"
      provides: "传输器选择和配置文档"
      min_lines: 250
    - path: "docs/modules/rpc/middleware.md"
      provides: "RPC 中间件使用文档"
      min_lines: 200
    - path: "docs/modules/rpc/service-discovery.md"
      provides: "服务发现集成文档"
      min_lines: 200
    - path: "docs/modules/rpc/connection-pool.md"
      provides: "连接池配置文档"
      min_lines: 200
    - path: "docs/modules/rpc/swoole-integration.md"
      provides: "Swoole 集成文档"
      min_lines: 200
    - path: "docs/modules/rpc/testing.md"
      provides: "RPC 模块测试用例"
      min_lines: 150
  key_links:
    - from: "docs/modules/rpc/client.md"
      to: "src/rpc/client/RpcClient.php"
      via: "RPC 客户端引用"
      pattern: "RpcClient"
    - from: "docs/modules/rpc/transporters.md"
      to: "src/rpc/transporter/"
      via: "传输器实现引用"
      pattern: "Transporter"
    - from: "docs/modules/rpc/middleware.md"
      to: "src/rpc/client/middleware/"
      via: "中间件实现引用"
      pattern: "Middleware"
---

<objective>
为 Kuiper 框架的 RPC 模块编写完整的使用文档，涵盖客户端使用、传输器配置、中间件使用、服务发现、连接池、Swoole 集成和测试。

目的：让开发者能够快速掌握 RPC 框架的使用方法，构建高性能的微服务通信系统。

输出：8 个 RPC 模块文档文件，包含概述、客户端、传输器、中间件、服务发现、连接池、Swoole 集成和测试。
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
@src/rpc/client/RpcClient.php
@src/rpc/transporter/
@src/rpc/client/middleware/
@src/rpc/servicediscovery/
@src/rpc/middleware/
@src/rpc/server/

# 文档模式参考
@src/logger/README.md

# 现有文档参考
@docs/concepts/dependency-injection.md
@docs/concepts/attributes.md

# VitePress 配置
@docs/.vitepress/config.ts
</context>

<tasks>

<task type="auto">
  <name>Task 1: 创建 RPC 模块概述和客户端文档</name>
  <files>docs/modules/rpc/index.md, docs/modules/rpc/client.md</files>
  <action>
创建 RPC 模块概述文档 (docs/modules/rpc/index.md) 和客户端文档 (docs/modules/rpc/client.md)。

**概述文档 (index.md) 应包含：**
1. 模块简介：RPC 框架的用途和特性
2. 特性列表：多种传输器、中间件支持、服务发现、连接池、Swoole 协程
3. 架构设计：客户端、服务端、传输器、中间件的架构
4. 快速开始：最简单的 RPC 调用示例
5. 文档导航：各子文档的链接

**客户端文档 (client.md) 应包含：**
1. RpcClient 介绍：RPC 客户端的核心类
2. 客户端创建：如何创建和配置 RpcClient
3. RPC 调用：同步调用和异步调用
4. 请求创建：创建 RPC 请求的方法
5. 响应处理：处理 RPC 响应和错误
6. 客户端属性：#[RpcClient] 属性的使用
7. 完整示例：用户服务的 RPC 客户端示例

**参考 src/rpc/client/RpcClient.php 和 src/rpc/attribute/RpcClient.php**

展示实际的 RPC 客户端使用场景，如用户服务调用、订单服务等。
  </action>
  <verify>
    <automated>ls -la docs/modules/rpc/ | grep -E "index.md|client.md"</automated>
    <automated>grep -c "RpcClient" docs/modules/rpc/client.md | head -1</automated>
    <automated>grep -c "#\[RpcClient\]" docs/modules/rpc/client.md | head -1</automated>
  </verify>
  <done>
    - docs/modules/rpc/index.md 存在且包含模块概述
    - docs/modules/rpc/client.md 包含客户端使用说明
    - 示例展示实际使用场景
  </done>
</task>

<task type="auto">
  <name>Task 2: 创建传输器和中间件文档</name>
  <files>docs/modules/rpc/transporters.md, docs/modules/rpc/middleware.md</files>
  <action>
创建传输器文档 (docs/modules/rpc/transporters.md) 和中间件文档 (docs/modules/rpc/middleware.md)。

**传输器文档应包含：**
1. 传输器概述：传输器的作用和接口
2. GuzzleHttpTransporter：基于 Guzzle 的 HTTP 传输
3. SocketTcpTransporter：TCP Socket 传输
4. SwooleTcpTransporter：Swoole TCP 传输
5. SwooleCoroutineTcpTransporter：Swoole 协程 TCP 传输
6. 传输器选择：不同场景的传输器选择建议
7. 传输器配置：各种传输器的配置参数
8. 性能对比：不同传输器的性能特点
9. 完整示例：各种传输器的配置示例

**中间件文档应包含：**
1. 中间件概念：RPC 中间件的工作原理
2. 内置中间件：
   - RetryMiddleware：自动重试
   - CircuitBreakerMiddleware：熔断器
   - ServiceDiscoveryMiddleware：服务发现
   - NormalizeArgumentsMiddleware：参数规范化
3. 中间件顺序：中间件执行顺序的说明
4. 自定义中间件：如何创建自定义中间件
5. 中间件属性：#[Retry], #[CircuitBreaker], #[Ignore] 的使用
6. 完整示例：带中间件的 RPC 调用示例

**参考 src/rpc/transporter/ 和 src/rpc/client/middleware/**

展示不同传输器的使用场景和中间件的组合使用。
  </action>
  <verify>
    <automated>grep -c "GuzzleHttpTransporter" docs/modules/rpc/transporters.md | head -1</automated>
    <automated>grep -c "Swoole" docs/modules/rpc/transporters.md | head -1</automated>
    <automated>grep -c "#\[Retry\]" docs/modules/rpc/middleware.md | head -1</automated>
    <automated>grep -c "#\[CircuitBreaker\]" docs/modules/rpc/middleware.md | head -1</automated>
  </verify>
  <done>
    - 传输器文档包含所有传输器类型说明
    - 中间件文档包含所有内置中间件说明
    - 示例展示实际使用场景
  </done>
</task>

<task type="auto">
  <name>Task 3: 创建服务发现和连接池文档</name>
  <files>docs/modules/rpc/service-discovery.md, docs/modules/rpc/connection-pool.md</files>
  <action>
创建服务发现文档 (docs/modules/rpc/service-discovery.md) 和连接池文档 (docs/modules/rpc/connection-pool.md)。

**服务发现文档应包含：**
1. 服务发现概述：服务发现的作用和原理
2. ServiceResolverInterface：服务发现接口
3. InMemoryServiceResolver：内存服务解析器
4. DnsServiceResolver：DNS 服务解析器
5. ChainedServiceResolver：链式服务解析器
6. CachedServiceResolver：缓存服务解析器
7. 服务发现配置：如何配置服务发现
8. 服务注册：服务端如何注册服务
9. 完整示例：微服务架构下的服务发现配置

**连接池文档应包含：**
1. 连接池概述：连接池的作用和优势
2. PooledTransporter：连接池传输器
3. 连接池配置：连接池参数配置
4. 连接管理：连接的创建、复用和销毁
5. 连接池监控：连接池状态监控
6. 连接池最佳实践：连接池的使用建议
7. 完整示例：使用连接池的 RPC 客户端配置

**参考 src/rpc/servicediscovery/ 和 src/rpc/transporter/PooledTransporter.php**

展示服务发现和连接池在实际微服务架构中的应用。
  </action>
  <verify>
    <automated>grep -c "ServiceResolver" docs/modules/rpc/service-discovery.md | head -1</automated>
    <automated>grep -c "PooledTransporter" docs/modules/rpc/connection-pool.md | head -1</automated>
    <automated>grep -c "连接池" docs/modules/rpc/connection-pool.md | head -1</automated>
  </verify>
  <done>
    - 服务发现文档包含所有服务解析器说明
    - 连接池文档包含连接池配置和最佳实践
    - 示例展示实际微服务场景
  </done>
</task>

<task type="auto">
  <name>Task 4: 创建 Swoole 集成和测试文档</name>
  <files>docs/modules/rpc/swoole-integration.md, docs/modules/rpc/testing.md</files>
  <action>
创建 Swoole 集成文档 (docs/modules/rpc/swoole-integration.md) 和测试文档 (docs/modules/rpc/testing.md)。

**Swoole 集成文档应包含：**
1. Swoole 支持概述：RPC 与 Swoole 的集成
2. 协程客户端：SwooleCoroutineTcpTransporter 的使用
3. 协程服务端：基于 Swoole 的 RPC 服务端
4. 协程注意事项：协程环境下的特殊注意事项
5. 性能优势：Swoole 相比传统方式的优势
6. 配置示例：Swoole 环境下的 RPC 配置
7. 完整示例：基于 Swoole 的微服务通信示例

**测试文档应包含：**
1. 测试 RPC 客户端：使用 PHPUnit 测试 RPC 调用
2. Mock 传输器：模拟传输器进行测试
3. 测试中间件：验证中间件行为
4. 集成测试：测试完整的 RPC 调用流程
5. 测试最佳实践：RPC 测试的推荐方法
6. 完整示例：RPC 服务的完整测试用例

**参考 src/rpc/ 和 tests/rpc/**

展示 Swoole 环境下的 RPC 使用和测试方法。
  </action>
  <verify>
    <automated>grep -c "Swoole" docs/modules/rpc/swoole-integration.md | head -1</automated>
    <automated>grep -c "协程" docs/modules/rpc/swoole-integration.md | head -1</automated>
    <automated>grep -c "PHPUnit" docs/modules/rpc/testing.md | head -1</automated>
    <automated>grep -c "Mock" docs/modules/rpc/testing.md | head -1</automated>
  </verify>
  <done>
    - Swoole 集成文档包含协程使用说明
    - 测试文档包含完整的测试示例
    - 示例展示实际应用场景
  </done>
</task>

</tasks>

<verification>
1. 所有文档文件存在于 docs/modules/rpc/ 目录
2. 每个文档遵循 src/logger/README.md 的结构模式
3. 所有代码示例包含 declare(strict_types=1) 和必要的 use 语句
4. 传输器文档包含所有传输器类型
5. 中间件文档包含所有内置中间件
6. 服务发现文档包含各种服务解析器
7. 连接池文档包含连接池配置和最佳实践
8. Swoole 集成文档包含协程使用说明
9. 文档使用中文编写
</verification>

<success_criteria>
- RPC 模块文档覆盖了 RPC-01 到 RPC-06 所有需求
- 文档结构清晰，易于导航
- 示例代码完整可运行
- 文档内容与源码实现一致
- 开发者能够根据文档构建完整的 RPC 服务
</success_criteria>

<output>
After completion, create `.planning/phases/03-core-modules/03-03-SUMMARY.md`
</output>
