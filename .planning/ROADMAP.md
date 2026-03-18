# Roadmap: Kuiper 框架文档完善项目

## 概述

为 Kuiper PHP 微服务框架构建完整的文档体系，从零开始建立文档基础设施，逐步覆盖所有核心模块，最终达到框架正式对外发布的文档标准。这是一个面向文档的路线图，每个阶段交付可验证的文档成果。

## Phases

**阶段编号说明:**
- 整数阶段 (1, 2, 3): 计划的里程碑工作
- 小数阶段 (2.1, 2.2): 紧急插入工作（标记为 INSERTED）

小数阶段按数值顺序出现在其相邻整数之间。

- [x] **Phase 1: 文档基础架构** - 建立文档基础设施和测试框架 (完成 2026-03-03)
- [x] **Phase 2: 快速入门和核心概念** - 让新用户快速上手并理解框架原理 (完成 2026-03-03)
- [x] **Phase 3: 核心模块文档** - 覆盖 Web、DI、RPC 等主要功能模块 (完成 2026-03-03)
- [x] **Phase 4: 支撑模块和发布准备** - 完成缓存、日志、反射、Swoole 文档并准备发布 (完成 2026-03-03)

## Phase Details

### Phase 1: 文档基础架构
**Goal**: 建立完整的文档基础设施，确保后续文档工作有坚实基础
**Depends on**: 无（第一阶段）
**Requirements**: DOCS-INFRA-01, DOCS-INFRA-02, DOCS-INFRA-03, DOCS-INFRA-04, DOCS-INFRA-05, DOCS-INFRA-06, DOCS-INFRA-07, DOCS-INFRA-08
**Success Criteria** (what must be TRUE):
  1. 开发者可以访问 VitePress 静态文档站点并浏览中文文档 ✅
  2. 文档站点具有完整的导航结构和搜索功能 ✅
  3. 文档中的所有代码示例可通过自动化测试验证 ✅
  4. CI/CD 流程包含文档验证检查，失败的 PR 会被阻止 ✅
  5. API 文档可自动生成并与代码保持同步 ✅
**Plans**: ✅ 已完成 (2026-03-03)

Plans:
- [x] 01-01: 搭建 VitePress 站点和中文 i18n 配置 ([SUMMARY](phases/01-docs-infra/01-SUMMARY.md)) ✅
- [x] 01-02: 建立文档测试框架和 CI 验证 ([SUMMARY](phases/01-docs-infra/02-SUMMARY.md)) ✅
- [x] 01-03: 实现 API 文档自动生成 ([SUMMARY](phases/01-docs-infra/03-SUMMARY.md)) ✅

### Phase 2: 快速入门和核心概念
**Goal**: 让新用户能够在 10 分钟内运行第一个 Kuiper 应用并建立框架心智模型
**Depends on**: Phase 1
**Requirements**: QUICK-01, QUICK-02, QUICK-03, QUICK-04, QUICK-05, CONCEPT-01, CONCEPT-02, CONCEPT-03, CONCEPT-04, CONCEPT-05
**Success Criteria** (what must be TRUE):
  1. 新用户可以通过安装指南在 5 分钟内完成框架安装
  2. 用户可以按照快速入门文档运行第一个 Hello World 应用
  3. 用户理解依赖注入容器和属性系统的工作原理
  4. 用户理解应用生命周期和配置系统
**Plans**: ✅ 已规划 (2026-03-03)

Plans:
- [x] 02-01: 编写安装指南和快速入门教程 ([SUMMARY](phases/02-quick-start-concepts/02-01-SUMMARY.md)) ✅
- [x] 02-02: 编写核心概念文档（DI、属性、生命周期、配置）([SUMMARY](phases/02-quick-start-concepts/02-02-SUMMARY.md)) ✅

### Phase 3: 核心模块文档
**Goal**: 为 Web 框架、依赖注入、RPC 三个核心模块提供完整的使用文档和示例
**Depends on**: Phase 2
**Requirements**: WEB-01, WEB-02, WEB-03, WEB-04, WEB-05, WEB-06, WEB-07, WEB-08, DI-01, DI-02, DI-03, DI-04, DI-05, DI-06, RPC-01, RPC-02, RPC-03, RPC-04, RPC-05, RPC-06
**Success Criteria** (what must be TRUE):
  1. 开发者可以创建 Web 控制器并定义路由
  2. 开发者可以使用依赖注入的@Component、@Configuration、@Bean 属性
  3. 开发者可以配置和使用 RPC 客户端进行服务通信
  4. 每个模块的文档都包含可运行的测试用例
**Plans**: ✅ 已完成 (2026-03-03)

Plans:
- [x] 03-01: 编写 Web 框架模块文档（路由、控制器、中间件、视图） ([SUMMARY](phases/03-core-modules/03-01-SUMMARY.md)) ✅
- [x] 03-02: 编写依赖注入模块文档（容器配置、组件扫描、Bean 定义） ([SUMMARY](phases/03-core-modules/PLAN-02-SUMMARY.md)) ✅
- [x] 03-03: 编写 RPC 框架模块文档（客户端、传输器、中间件、服务发现） ([SUMMARY](phases/03-core-modules/PLAN-03-SUMMARY.md)) ✅

### Phase 03.1: 缺少 serializer 模块文档 (INSERTED)

**Goal:** 创建 serializer 模块完整文档
**Requirements**: DOCS-01, DOCS-02, DOCS-03
**Depends on:** Phase 3
**Plans:** 4/4 plans complete

Plans:
- [ ] 03.1-01: 创建 Serializer 模块概述文档 (index.md)
- [x] 03.1-02: 创建标准化器使用指南 (normalizer.md) ([SUMMARY](phases/03.1-serializer/03.1-02-SUMMARY.md)) ✅
- [ ] 03.1-03: 创建配置参考文档 (configuration.md)
- [ ] 03.1-04: 创建代码示例和集成测试

### Phase 4: 支撑模块和发布准备
**Goal**: 完成缓存、日志、反射、Swoole 等支撑模块文档，补充最佳实践、API 参考和故障排查，准备正式发布
**Depends on**: Phase 3
**Requirements**: CACHE-01, CACHE-02, CACHE-03, CACHE-04, CACHE-05, CACHE-06, LOG-01, LOG-02, LOG-03, LOG-04, LOG-05, REFLECT-01, REFLECT-02, REFLECT-03, SWOOLE-01, SWOOLE-02, SWOOLE-03, SWOOLE-04, BEST-01, BEST-02, BEST-03, BEST-04, BEST-05, API-01, API-02, API-03, API-04, TROUBLE-01, TROUBLE-02, TROUBLE-03, TROUBLE-04, RELEASE-01, RELEASE-02, RELEASE-03, RELEASE-04
**Success Criteria** (what must be TRUE):
  1. 开发者可以配置和使用缓存系统（PSR-6/PSR-16、Redis、多级缓存）
  2. 开发者可以配置日志系统并理解日志级别和处理器
  3. 开发者可以使用 Swoole 协程和连接池
  4. 开发者可以查阅 API 参考和最佳实践指南
  5. 开发者可以解决常见问题和故障排查
  6. 所有发布标准检查项已验证通过
**Plans**: ✅ 已规划 (2026-03-03)

Plans:
- [x] 04-01: 编写缓存模块文档（配置、PSR 实现、驱动、多级缓存、测试）([SUMMARY](phases/04-support-modules-release/04-01-SUMMARY.md)) ✅
- [x] 04-02: 编写日志模块文档（配置、Monolog、处理器/格式化器、测试）([SUMMARY](phases/04-support-modules-release/04-02-SUMMARY.md)) ✅
- [x] 04-03: 编写反射工具和 Swoole 集成文档（类型解析、PHPDoc、协程、连接池、测试）([SUMMARY](phases/04-support-modules-release/04-03-SUMMARY.md)) ✅
- [x] 04-04: 编写最佳实践、API 参考和故障排查文档，执行发布验证（[SUMMARY](phases/04-support-modules-release/04-04-SUMMARY.md)) ✅
- [x] 04-05: Gap Closure - VitePress 导航配置和需求状态更新（[SUMMARY](phases/04-support-modules-release/04-05-SUMMARY.md)) ✅

## Progress

**执行顺序：**
阶段按数值顺序执行：2 → 2.1 → 2.2 → 3 → 3.1 → 4

| Phase | Plans Complete | Status | Completed |
|-------|----------------|--------|-----------|
| 1. 文档基础架构 | 3/3 | 已完成 | 2026-03-03 |
| 2. 快速入门和核心概念 | 2/2 | 已完成 | 2026-03-03 |
| 3. 核心模块文档 | 3/3 | 已完成 | 2026-03-03 |
| 4. 支撑模块和发布准备 | 5/5 | 已完成 | 2026-03-03 |
| 5. 修复单元测试 | 14/13 | Complete   | 2026-03-04 |

### Phase 5: 修复所有单元测试，确保所有模块单元测试都能通过

**Goal:** 修复所有单元测试，确保所有模块单元测试都能通过
**Requirements:** TEST-01, TEST-02, TEST-03
**Depends on:** Phase 4
**Plans:** 14/13 plans complete

Plans:
- [x] 05-01: 致命错误修复 - 命名空间和依赖 ([SUMMARY](phases/05-fix-unit-tests/05-01-SUMMARY.md))
- [x] 05-02: 源代码问题修复 - 移除调试代码 ([SUMMARY](phases/05-fix-unit-tests/05-02-SUMMARY.md))
- [x] 05-03: 命名空间统一 - 运行时错误修复 ([SUMMARY](phases/05-fix-unit-tests/05-03-SUMMARY.md))
- [x] 05-04: Swoole 测试条件跳过 ([SUMMARY](phases/05-fix-unit-tests/05-04-SUMMARY.md))
- [x] 05-05: 断言失败修复 ([SUMMARY](phases/05-fix-unit-tests/05-05-SUMMARY.md))
- [x] 05-06: 最终验证和清理 ([SUMMARY](phases/05-fix-unit-tests/05-06-SUMMARY.md))
- [x] 05-07: RPC 缺失类 - GeneratedClass 和 ClientSettings ([SUMMARY](phases/05-fix-unit-tests/05-07-SUMMARY.md)) [Gap Closure]
- [x] 05-08: RPC ServiceEndpoint 格式修复 ([SUMMARY](phases/05-fix-unit-tests/05-08-SUMMARY.md)) [Gap Closure]
- [x] 05-09: FileDriver.php 语法错误修复 ([SUMMARY](phases/05-fix-unit-tests/05-09-SUMMARY.md)) [Gap Closure]
- [x] 05-10: RPC Transporter Mock 返回类型修复 ([SUMMARY](phases/05-fix-unit-tests/05-10-SUMMARY.md)) [Gap Closure]
- [x] 05-11: AccessLog Logger 注入修复 ([SUMMARY](phases/05-fix-unit-tests/05-11-SUMMARY.md)) [Gap Closure]
- [ ] 05-12: GeneratedClass eval() 方法修复 ([PLAN](phases/05-fix-unit-tests/05-12-PLAN.md)) [Gap Closure]
- [ ] 05-13: Web 测试逻辑问题修复 ([PLAN](phases/05-fix-unit-tests/05-13-PLAN.md)) [Gap Closure]

### Phase 6: ReflectionNamespace 缓存需要构造函数参数 fileCache, ComponentScan 未提供，如何配置

**Goal:** 为 ComponentScanner 添加 ReflectionNamespace 缓存支持，提升组件扫描性能
**Depends on:** Phase 5
**Plans:** 1/1 plans complete

Plans:
- [ ] 06-01: 为 ComponentScanner 添加缓存参数支持 ([PLAN](phases/06-reflectionnamespace-filecache-componentscan/06-01-PLAN.md))

### Phase 06.1: 在 CacheConfiguration 中添加适合 UseStatementCache 中使用的专用缓存配置，可以根据项目配置启用或禁用，统一管理项目元信息缓存，符合 php 框架最佳实践。在 ReflectionConfiguration 中依赖 CacheConfiguration (INSERTED)

**Goal:** [Urgent work - to be planned]
**Requirements**: TBD
**Depends on:** Phase 6
**Plans:** 0 plans

Plans:
- [ ] TBD (run /gsd:plan-phase 06.1 to break down)

### Phase 7: 重构 rpc：Request，Response 消息模型不继承 http Message

**Goal:** 重构 RPC 消息模型接口，使其不再继承 PSR-7 HTTP Message 接口
**Requirements:** RPC-REFACTOR-01, RPC-REFACTOR-02, RPC-REFACTOR-03, RPC-REFACTOR-04, RPC-REFACTOR-05
**Depends on:** Phase 6
**Plans:** 2/2 plans complete

Plans:
- [x] 07-01: 重构 RpcRequestInterface 和 RpcResponseInterface 为独立接口 ([PLAN](phases/07-rpc-request-response-http-message/07-01-PLAN.md)) - COMPLETED
- [ ] 07-02: 适配 Transporter 层以使用新的消息接口 ([PLAN](phases/07-rpc-request-response-http-message/07-02-PLAN.md))

### Phase 07.5: 实现 HttpJsonRpcCodec 和 TcpJsonRpcCodec (INSERTED)

**Goal:** 创建 HttpJsonRpcCodec 和 TcpJsonRpcCodec 实现，桥接传输层（HTTP/TCP）与 RPC 协议层（JSON-RPC）
**Requirements**: TBD
**Depends on:** Phase 7
**Plans:** 2/2 plans complete

Plans:
- [x] 07.5-01: 创建 AbstractJsonRpcCodec 和 HttpJsonRpcCodec/TcpJsonRpcCodec 实现 ([SUMMARY](phases/07.5-httpjsonrpccodec-tcpjsonrpccodec/07.5-01-SUMMARY.md)) - COMPLETED
- [x] 07.5-02: 更新 CodecRegistry 和 Session 类使用 CodecInterface ([SUMMARY](phases/07.5-httpjsonrpccodec-tcpjsonrpccodec/07.5-02-SUMMARY.md)) - COMPLETED

### Phase 07.4: 按此类关系和方法重构 rpc (INSERTED)

**Goal:** 重构 TransporterInterface，从 createSession() 方法改为 send() 方法
**Requirements**: TBD
**Depends on:** Phase 7.3
**Plans:** 2/2 plans

Plans:
- [x] 07.4-01: 重构 TransporterInterface: createSession() → send() ([SUMMARY](phases/07.4-rpc/07.4-01-SUMMARY.md)) - COMPLETED
- [x] 07.4-02: 更新连接池和会话实现 ([SUMMARY](phases/07.4-rpc/07.4-02-SUMMARY.md)) - COMPLETED

### Phase 07.3: 需要新增一个抽象为传输层的 request, response 对象。对于 http 协议，可以使用 psr-7 message 实现；对于 tcp 要创建。 SessionInterface send 方法参数为 传输层的 request, receive 方法 返回值为传输层 response。在 codec 中 encode 将 rpc request转换成传输层 request ， decode 将传输层 response 转换成 rpc response (INSERTED)

**Goal:** 为 RPC 框架新增传输层 Request/Response 抽象，创建独立的传输层消息接口
**Requirements**: RPC-TRANSPORT-01, RPC-TRANSPORT-02
**Depends on:** Phase 7
**Plans:** 1/1 plans

Plans:
- [x] 07.3-01: 创建传输层 Request/Response 接口和实现 ([SUMMARY](phases/07.3-request-response-http-psr-7-message-tcp-sessioninterface-send-request-receive-response-codec-encode-rpc-request-request-decode-response-rpc-response/07.3-01-SUMMARY.md)) - COMPLETED

### Phase 07.1: 重构 rpc transporter: 数据编码解码抽象层 (INSERTED)

**Goal:** 将 Transporter 中的数据编码/解码逻辑抽象为独立的 Codec 层
**Requirements**: RPC-CODEC-01, RPC-CODEC-02
**Depends on:** Phase 7
**Plans:** 1/1 plans

Plans:
- [x] 07.1-01: 创建 Codec 接口层并重构 Transporter ([PLAN](phases/07.1-rpc-transporter-transporter-rpc-rpc/07.1-01-PLAN.md))

### Phase 07.2: codec 层要适配 http, tcp 等协议，并能支持扩展信息传递，比如 opentelemetry trace, http headers 等 (INSERTED)

**Goal:** 为 Codec 层添加 HTTP/TCP 等协议的扩展信息传递支持，包括 HTTP headers、OpenTelemetry trace 等
**Depends on:** Phase 7.1
**Plans:** 5/5 plans

Plans:
- [ ] 07.2-01: 创建 RpcContext 接口层并实现扩展信息传递机制 ([PLAN](phases/07.2-codec-http-tcp-opentelemetry-trace-http-headers/07.2-01-PLAN.md))
- [ ] 07.2-02: 修改 Codec 接口添加 Context 参数 ([PLAN](phases/07.2-codec-http-tcp-opentelemetry-trace-http-headers/07.2-02-PLAN.md))
- [ ] 07.2-03: 实现 HTTP 协议扩展信息传递 - X-Rpc- 前缀 headers ([PLAN](phases/07.2-codec-http-tcp-opentelemetry-trace-http-headers/07.2-03-PLAN.md))
- [ ] 07.2-04: 实现 TCP 协议扩展信息传递 - 包装 header ([PLAN](phases/07.2-codec-http-tcp-opentelemetry-trace-http-headers/07.2-04-PLAN.md))
- [ ] 07.2-05: 实现 OpenTelemetry 集成 - W3C traceparent 支持 ([PLAN](phases/07.2-codec-http-tcp-opentelemetry-trace-http-headers/07.2-05-PLAN.md))

### Phase 07.2.1: 设计 rpc client, server 各种实体关系，实体包括 client/service stub, generated class, transporter, codec encoder/decoder, rpc request/response, endpoint, service locator, rpc method (INSERTED)

**Goal:** 设计 RPC Client/Server 的实体关系，明确各实体职责和交互方式
**Requirements**: TBD
**Depends on:** Phase 7.2
**Plans:** 1/1 plans

Plans:
- [ ] 07.2.1-01: 创建 RPC 实体关系设计文档 ([PLAN](phases/07.2.1-rpc-client-server-client-service-stub-generated-class-transporter-codec-encoder-decoder-rpc-request-response-endpoint-service-locator-rpc-method/07.2.1-01-PLAN.md))
