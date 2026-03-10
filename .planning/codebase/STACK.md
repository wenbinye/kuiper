# 技术栈

**分析日期:** 2026-03-03

## 编程语言

**主要语言:**
- PHP 8.1+ - 框架和应用的主要编程语言

**次要语言:**
- 无（PHP 是唯一的实现语言）

## 运行时

**环境:**
- PHP 8.1+ 运行时环境
- 支持 Swoole 扩展（高性能异步框架）

**包管理器:**
- Composer（PHP 包管理器）
- 锁文件: 存在 composer.lock

## 框架

**核心:**
- Kuiper - 自定义 PHP 微服务框架（类似 Spring Boot）
- PHP-DI - 依赖注入容器
- Slim 4 - Web 组件的 HTTP 微框架

**测试:**
- PHPUnit 11 - 单元和集成测试框架

**构建/开发:**
- Symfony Console - CLI 框架
- PHP-CS-Fixer - 代码格式化和样式修复
- Composer PHP-CS-Plugin - 代码质量插件集成

## 关键依赖

**关键:**
- PHP-DI ^7.1 - 依赖注入容器核心
- GuzzleHTTP ^7.10 - RPC 调用的 HTTP 客户端
- Monolog ^3.9 - 日志框架
- nikic/php-parser ^5.3.0 - PHP 代码解析
- PHPDocumentor/Reflection-Docblock ^5.6 - DocBlock 反射

**基础设施:**
- PSR 标准（PSR-7、PSR-12、PSR-17、PSR-18）
- PSR-Simple-Cache ^3.0 - 缓存接口
- PSR-Cache ^3.0 - 缓存互操作性
- Laminas/Laminas-Code ^4.16 - 代码生成和反射

## 配置

**环境:**
- 通过 Symfony/Dotenv 支持环境变量
- 配置解析器支持环境变量替换（ENV.APP_NAME）
- 支持多个配置文件: src/config.php、src/container.php

**构建:**
- PSR-4 自动加载
- 基于文件的自动加载（src/helper/functions.php）

## 平台要求

**开发:**
- PHP 8.1+ 开发环境
- Composer 用于包管理
- PHP-CS-Fixer 用于代码格式化

**生产:**
- PHP 8.1+ 运行时，带 Swoole 扩展（可选，用于高性能）
- Redis 用于缓存和会话存储（可选）

---

*栈分析: 2026-03-03*
