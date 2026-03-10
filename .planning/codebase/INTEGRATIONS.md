# 外部集成

**分析日期:** 2026-03-03

## API 和外部服务

**HTTP 客户端:**
- GuzzleHTTP ^7.10 - 用于 RPC 客户端 HTTP 请求
  - SDK/客户端: Guzzle\Http\Client
  - 认证: 支持自定义认证头

**RPC 服务:**
- JSON-RPC 协议支持
- TCP 传输，使用 EOF 分割
- 基于 Web 的 RPC 调用的 HTTP 传输
- 协议灵活性: 通过 JSONRPC_CLIENT_PROTOCOL 配置

## 数据存储

**数据库:**
- 未检测到内置数据库支持
- 框架无关 - 通过 PHP-DI 集成支持任何数据库

**文件存储:**
- 仅本地文件系统
- 未检测到云存储 SDK

**缓存:**
- Redis（可选）- 通过 ext-redis 扩展和 PHPRedis
  - 连接: 环境变量 REDIS_SERVER、REDIS_PORT、REDIS_DATABASE
  - 客户端: 自定义 RedisFactory 用于连接管理
- 数组缓存（内存）
- 链式缓存实现，用于多级缓存

## 认证和身份

**认证提供者:**
- 通过 web/security/Auth 的自定义认证系统
- 通过 Session 中间件的基于会话的认证
- ACL（访问控制列表）实现，通过 Acl/AclInterface
- 通过 UserIdentityNormalizerInterface 的自定义用户身份规范化

**实现:**
- @PreAuthorize 属性用于方法级安全
- @LoginOnly 中间件用于受保护路由
- 通过 CsrfToken 中间件进行 CSRF 保护
- 通过 PermissionEvaluator 进行自定义权限评估

## 监控和可观察性

**错误跟踪:**
- 自定义错误处理器
- Monolog 集成，用于结构化日志记录
- 多种错误渲染器（JSON、XML、HTML、纯文本）

**日志:**
- Monolog ^3.9，带有各种处理器
- 通过 web/logging/AccessLog 进行访问日志记录
- JSON-RPC 服务器的请求/响应日志记录
- 可配置的日志采样率
- 结构化 JSON 日志支持

## CI/CD 和部署

**托管:**
- 没有特定的托管平台依赖
- Swoole 支持用于高性能部署
- 支持传统 PHP-FPM 部署

**CI 流水线:**
- 用于测试和代码质量的 PHP 脚本
- 用于测试执行的 Composer 脚本

## 环境配置

**必需的环境变量:**
- APP_ENV - 应用环境
- APP_NAME - 应用名称
- JSONRPC_CLIENT_PROTOCOL - RPC 协议（默认: http）
- REDIS_SERVER、REDIS_PORT、REDIS_DATABASE - Redis 配置
- WEB_* - Web 应用配置标志

**密钥位置:**
- 通过 Symfony/Dotenv 支持 .env 文件
- 未检测到硬编码密钥

## Webhook 和回调

**传入:**
- JSON-RPC 端点支持
- 通过 Slim 4 进行 HTTP 请求处理
- 多种传输协议（TCP、HTTP）

**传出:**
- 带有可配置传输器的 RPC 客户端
- 通过 Guzzle 进行外部 API 调用的 HTTP 客户端
- 支持重试和熔断器模式

---

*集成审计: 2026-03-03*
