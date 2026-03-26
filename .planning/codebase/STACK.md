# Technology Stack

**Analysis Date:** 2026-03-27

## Languages

**Primary:**
- PHP 8.1+ - All framework source code, library implementation

## Runtime

**Environment:**
- Standard PHP (cli/fpm) or Swoole extension (optional, for coroutine support)
- No external runtime required; standard PHP process model

**Package Manager:**
- Composer 2.x
- Lockfile: `composer.lock` (present in repo)

## Frameworks

**Core:**
- PHP-DI v7.1 - Dependency injection container
- Slim v4.15 - Web framework foundation
- laminas-code v4.16 - Code generation (PHP attribute/annotation parsing)
- symfony/console v7.3 - CLI commands
- symfony/dotenv v7.3 - Environment variable loading

**Serialization:**
- phpdocumentor/reflection-docblock v5.6 - DocBlock parsing
- nikic/php-parser v5.3 - PHP code parsing
- cuyz/valinor v2.3 - Type normalization/validation
- twig/twig v3.21 - Template engine (optional view layer)

**HTTP Client:**
- Guzzle v7.10 - HTTP client used by `HttpClientFactory`
- guzzlehttp/psr7 v2.8 - PSR-7 HTTP message implementation

**Logging:**
- Monolog v3.9 - PSR-3 logging

**Testing:**
- PHPUnit v11.0 - Test framework
- Prophecy v2.0 (via phpspec/prophecy-phpunit) - Mocking
- Mockery v1.6 - Alternative mocking

**Code Quality:**
- PHP-CS-Fixer v3.x (via winwin/composer-phpcs-plugin) - Code style fixing
- ide-helper packages (swoole/ide-helper) - IDE autocompletion

**Swoole Integration (Optional):**
- swoole/ide-helper v6.0 - Swoole IDE support
- runtime/swoole v0.4 - Swoole runtime integration

## Key Dependencies

**Critical:**
- `php-di/php-di` - Core DI container, underpins all component wiring
- `slim/slim` - Web request/response pipeline and routing
- `guzzlehttp/guzzle` - HTTP client transport for `HttpClientFactory`
- `monolog/monolog` - Logging pipeline

**Infrastructure:**
- `psr/cache` / `psr/simple-cache` - Cache abstractions (Redis, file, memory)
- `laminas/laminas-code` - ReflectionAttributes and class metadata generation
- `nikic/php-parser` - Dynamic PHP parsing (route annotation processing)
- `symfony/dotenv` - Environment variable loading from `.env`

## Configuration

**Environment:**
- Via `symfony/dotenv` - loads `.env` files
- Key env vars: `APP_ENV`, `APP_NAME`, `APP_DEBUG`, `LOGGING_PATH`, `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD`, `REDIS_DATABASE`
- Component scan caching: `COMPONENT_SCAN_CACHE_ENABLED`, `COMPONENT_SCAN_CACHE_TYPE`, `COMPONENT_SCAN_CACHE_DIR`

**Build:**
- `.php-cs-fixer.dist.php` - PHP-CS-Fixer rules (Symfony style, strict_param, declare_strict_types, short arrays)
- `phpunit.xml.dist` - PHPUnit configuration (unit/integration test suites)
- GitHub Actions CI (4 workflows)

**API Docs:**
- `scripts/generate-api-docs.php` - Custom doc generation script
- GitHub Pages deployment via VitePress

## Platform Requirements

**Development:**
- PHP 8.1+
- Composer 2.x
- Git

**Production:**
- PHP 8.1+ with extensions: `redis` (optional, for Redis driver), `swoole` (optional, for coroutine support)
- Web server (Nginx/Apache) with PHP-FPM, or Swoole server

---

*Stack analysis: 2026-03-27*
