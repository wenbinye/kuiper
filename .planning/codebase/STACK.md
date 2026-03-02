# Technology Stack

**Analysis Date:** 2026-03-03

## Languages

**Primary:**
- PHP 8.1+ - Main programming language for framework and applications

**Secondary:**
- None (PHP is the only implementation language)

## Runtime

**Environment:**
- PHP 8.1+ runtime environment
- Support for Swoole extension (high-performance async framework)

**Package Manager:**
- Composer (PHP package manager)
- Lockfile: composer.lock present

## Frameworks

**Core:**
- Kuiper - Custom PHP microservice framework (similar to Spring Boot)
- PHP-DI - Dependency injection container
- Slim 4 - HTTP microframework for web components

**Testing:**
- PHPUnit 11 - Unit and integration testing framework

**Build/Dev:**
- Symfony Console - CLI framework
- PHP-CS-Fixer - Code formatting and style fixing
- Composer PHP-CS-Plugin - Code quality plugin integration

## Key Dependencies

**Critical:**
- PHP-DI ^7.1 - Dependency injection container core
- GuzzleHTTP ^7.10 - HTTP client for RPC calls
- Monolog ^3.9 - Logging framework
- nikic/php-parser ^5.3.0 - PHP code parsing
- PHPDocumentor/Reflection-Docblock ^5.6 - Docblock reflection

**Infrastructure:**
- PSR standards (PSR-7, PSR-12, PSR-17, PSR-18)
- PSR-Simple-Cache ^3.0 - Cache interface
- PSR-Cache ^3.0 - Cache interoperability
- Laminas/Laminas-Code ^4.16 - Code generation and reflection

## Configuration

**Environment:**
- Environment variable support via Symfony/Dotenv
- Configuration resolver with environment variable replacement (ENV.APP_NAME)
- Multiple config files support: src/config.php, src/container.php

**Build:**
- PSR-4 autoloading
- File-based autoloading (src/helper/functions.php)

## Platform Requirements

**Development:**
- PHP 8.1+ development environment
- Composer for package management
- PHP-CS-Fixer for code formatting

**Production:**
- PHP 8.1+ runtime with Swoole extension (optional for high performance)
- Redis for caching and session storage (optional)

---

*Stack analysis: 2026-03-03*
