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

```bash
# 通过 Composer 安装
composer create-project kuiper/app my-app

# 启动内置服务器
cd my-app
php -S localhost:8000 -t public
```

## 文档导航

- [快速入门](/guide/getting-started) - 10 分钟上手 Kuiper
- [v0.9 迁移说明](/guide/migration-v0.9) - 从 v0.8 升级的破坏性变更与迁移动作
- [核心概念](/concepts/dependency-injection) - 理解框架核心原理
- [模块文档](/modules/di/) - 各模块详细使用指南
