# RPC Proxy 生命周期管理 — 头脑风暴记录

> 文档语言: 简体中文
> 日期: 2026-03-31
> 发起人: 用户

## 讨论目标

讨论 `docs/ideas/rpc.md` 设计文档中 **Proxy 生命周期管理** 的实现方案。

## 现状分析

### 已有基础设施 ✅

| 组件 | 文件 | 状态 |
|------|------|------|
| Proxy 生成器 | `ProxyGenerator.php` | ✅ 基于 Laminas CodeGenerator 生成代理类代码 |
| 动态类注册 | `GeneratedClass.php` | ✅ 包含类名+代码，`eval()` 动态注册 |
| 客户端属性 | `#[RpcClient]` | ✅ 在接口上声明服务元信息 |
| Executor 工厂 | `RpcExecutorFactory` | ✅ 持有 handler + middlewares |
| Request 工厂 | `RpcRequestFactory` | ✅ 从 proxy 提取 #[RpcClient] 属性 |

### 缺失的环节 ❌

1. DI 容器不知道要注册哪些接口的代理
2. 没有 `RpcClientConfiguration` 类来统筹
3. `ProxyGenerator` 每次 `new` 自身，未作为容器 Bean
4. `HttpProxyClientFactory::create()` 里 `new RpcExecutorFactory(...)` 完全绕开 DI 容器
5. `ComponentScanner` 只扫描类（用 `getClasses()`），不扫描接口文件

### 关键发现

`ClassNodeVisitor.php:72` 已正确处理 `Interface_` AST 节点，属性解析也包含在内。`ClassMetadata` 有 `isInterface()` 标识类型。

但 `ComponentScanner::scan()` 只扫描类的 PSR-4 路径，不会发现接口文件。

## 用户决策

| 问题 | 决策 |
|------|------|
| `#[RpcClient]` 放在接口上还是类上？ | **接口上** |
| 是否让 ProxyGenerator 成为容器 Bean？ | **是，作为 Bean** |
| 是否支持 per-client middleware 定制？ | **不支持，先共享** |

## 选定方案

### 架构图

```
app/config.php
└─ 'application' => ['rpc' => ['clients' => [ServiceInterface::class, ...]]]
        │
        ▼
RpcClientConfiguration (@Configuration)
├─ 读取配置中的接口列表
├─ @Bean ProxyGenerator (@Component)
├─ @Bean RpcExecutorFactory
│   └─ 持有 MiddlewareInterface[]
└─ 遍历接口列表，调用 registerRpcClient(interface)
        │
        ▼
registerRpcClient(interface):
├─ new Component(new #[RpcClient], ReflectionClass(interface))
├─ ComponentCollection::register(component)
└─ containerDefinition[$interfaceClass] = factory(fn)
        │
        ▼
用户 $container->get(OrderServiceInterface::class)
        │
        ▼
factory:
├─ ProxyGenerator::generate(interfaceName)
├─ GeneratedClass::eval()
└─ new $proxyClass($container->get(RpcExecutorFactoryInterface::class))
```

### 接口发现机制

**配置驱动方案**：显式在 config 中列出接口。

不扩展 `ComponentScanner`，因为：
1. `#[RpcClient]` 接口是有意声明，显式配置符合意图
2. 不改变现有 `ComponentScanner` 行为
3. 配置可与 `component_scan` 路径配合

### 核心原则

1. **ProxyGenerator 作为 Bean** — `@Component` 标记，由 DI 容器管理生命周期
2. **共享 RpcExecutorFactory** — 所有服务共享一个 executor factory + middleware stack，不做 per-client 定制
3. **配置驱动** — 用户在 config 中显式列出需要生成的代理接口

## 待实现文件

```
新增:
src/rpc/client/RpcClientConfiguration.php   ← @Configuration 类
修改:
src/rpc/client/ProxyGenerator.php           ← 添加 @Component
src/container.php                          ← 注册 RpcClientConfiguration
```

## 待确认的子问题

1. **配置结构** — `application.rpc.clients` 数组直接放接口全限定名，还是放嵌套配置（如每个服务单独配）？
2. **默认 Transporter/Codec** — `RpcExecutorFactory` 中的 `RequestHandlerInterface` 从哪里来？是否有类似 `DefaultTransporterConfiguration` 的配置？

## 相关文件

- `src/rpc/client/ProxyGenerator.php` — 代理代码生成
- `src/rpc/client/RpcExecutorFactory.php` — executor 创建
- `src/rpc/client/RpcRequestFactory.php` — 请求构建
- `src/rpc/client/RpcExecutor.php` — 执行器实现
- `src/rpc/attribute/RpcClient.php` — 客户端属性
- `src/rpc/client/DefaultRpcRequestHandler.php` — 请求处理器
- `src/http/client/HttpProxyClientFactory.php` — 参考模式
- `src/http/client/HttpClientConfiguration.php` — 配置类参考
- `src/di/ComponentCollection.php` — 组件集合
- `src/di/ComponentScanner.php` — 组件扫描
- `src/reflection/analysis/ClassNodeVisitor.php` — AST 解析（含接口）
