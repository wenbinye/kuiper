# External Integrations

**Analysis Date:** 2026-03-27

## Data Storage

**Redis:**
- Client: PHP `redis` extension (preferred) or `predis/predis` (via Composer, no native extension needed)
- Used for: Cache (`RedisDriver`), resilience (rate limiting counter, circuit breaker state)
- DSN format: `redis://[password@]host:port/database`
- Files: `src/cache/stash/driver/RedisDriver.php`, `src/cache/RedisFactory.php`, `src/resilience/core/RedisCounterFactory.php`, `src/resilience/circuitbreaker/RedisStateStore.php`
- Config keys: `application.redis.host`, `application.redis.port`, `application.redis.password`, `application.redis.database`

**File Storage:**
- Local filesystem only (no cloud storage SDK)
- File cache driver: `src/cache/stash/driver/FileDriver.php`
- Path configurable via env: `CACHE_FILE_DIR` (default `sys_get_temp_dir()/kuiper-cache`)

**Database:**
- No ORM bundled; `aura/sqlquery` dev dependency available for query building
- DB module (`src/db/`) provides query builder, sharding rules, metadata, event listeners
- No specific database driver enforced (PDO-compatible)

## HTTP & External APIs

**HTTP Client:**
- `HttpClientFactory` (`src/http/client/HttpClientFactory.php`) creates Guzzle HTTP clients
- Configurable via `application.http_client` config with defaults from env vars
- Supports: timeout, connect timeout, retry middleware, logging middleware, custom middleware stack
- Env vars: `HTTP_CLIENT_TIMEOUT`, `HTTP_CLIENT_LOGGING`, `HTTP_CLIENT_LOG_FORMAT`, `HTTP_CLIENT_RETRY`
- Connection pooling via `ConnectionProxyGenerator` from Swoole pool module

**Template Rendering:**
- Twig v3 (optional, dev dependency) - `src/web/view/TwigView.php`
- PHP native views - `src/web/view/PhpView.php`

## Authentication & Security

**Auth (Custom):**
- No external auth provider bundled
- `src/web/security/` - Custom auth interfaces: `AuthInterface`, `UserIdentity`, `GenericUserIdentity`, `Acl`, `PermissionEvaluator`, `CsrfToken`
- Session: Cache-backed (`CacheStoreSessionFactory` with `CacheSessionHandler`)
- Encryption: Custom session encryption with `encryption_key` and `signing_key` config

**CSRF Protection:**
- `src/web/security/CsrfToken.php` - Custom CSRF token generation/validation

**Rate Limiting:**
- `SlidingWindowRateLimiter` backed by `CacheItemPoolInterface` (can be Redis, file, or memory)
- Env vars: `WEB_RATE_LIMIT_ENABLED`, `WEB_RATE_LIMIT_REQUEST_KEY`, `WEB_RATE_LIMIT_WINDOW`, `WEB_RATE_LIMIT_LIMIT`

## Caching

**Multi-level Cache (L1/L2/L3):**
- L1: In-memory (`Ephemeral` driver) - process-scoped
- L2: File cache (`FileDriver`) - persistent local
- L3: Redis (`RedisDriver`) - distributed
- `src/cache/CacheConfiguration.php` wires the composite cache chain

**Cache Namespace:**
- `CACHE_NAMESPACE`, `CACHE_LIFETIME`, `CACHE_MEMORY_ENABLED`, `CACHE_MEMORY_LIFETIME`, `CACHE_MEMORY_MAX_ITEMS`

## Swoole (Optional)

**Extensions:**
- `swoole` extension - Required for coroutine support
- `runtime/swoole` Composer package
- Used for: coroutine-aware logging (`CoroutineIdProcessor`), connection pooling (`PoolFactoryInterface`, `ConnectionProxyGenerator`), coroutine-safe HTTP client

**Pool Management:**
- `src/swoole/pool/` - Connection pool abstraction (TCP health check, connection proxy generation)
- `src/swoole/coroutine/` - Coroutine detection and helpers
- `src/swoole/concurrency/` - Concurrency utilities

## Resilience

**Retry:**
- Guzzle retry middleware (built into `HttpClientFactory`)
- `src/resilience/retry/` - Retry policies and event listeners

**Circuit Breaker:**
- `src/resilience/circuitbreaker/` - State store backed by Redis or in-memory
- `RedisStateStore` for distributed circuit breaker state

## Monitoring & Observability

**Logging:**
- Monolog with file and stream handlers
- Access log: `AccessLog` middleware writes to configurable log file
- Error log: `ErrorHandler` with per-media-type renderers (JSON, HTML, XML, plain text)
- Log path configurable via `LOGGING_PATH` env (default `logs/`)
- Levels: via `LOGGING_LEVEL` env

**No External APM/Error Tracking:**
- No Datadog, Sentry, or similar error tracking integration
- Error handling done via Slim ErrorMiddleware with configurable renderers

## CI/CD & Deployment

**Hosting:**
- Library/framework (published to Packagist)
- Documentation: GitHub Pages (VitePress)
- Deployment: `.github/workflows/docs-deploy.yml` - GitHub Actions Pages deployment

**CI Pipelines (GitHub Actions):**
- `test.yml` - PHPUnit unit tests (PHP 8.2), documentation tests
- `docs.yml` - VitePress build check
- `api-docs.yml` - API docs sync check
- `docs-deploy.yml` - VitePress build and GitHub Pages deploy

## Environment Configuration

**Required env vars (for full features):**
- `APP_ENV` - Environment (dev/prod)
- `REDIS_HOST` / `REDIS_PORT` / `REDIS_PASSWORD` / `REDIS_DATABASE` - Redis connection
- `LOGGING_PATH` - Log directory
- `WEB_SESSION_ENABLED` - Session feature toggle
- `WEB_SESSION_COOKIE_LIFETIME` - Session TTL

**Optional env vars:**
- `COMPONENT_SCAN_CACHE_ENABLED` / `COMPONENT_SCAN_CACHE_TYPE` / `COMPONENT_SCAN_CACHE_DIR` - Component scan caching
- `CACHE_*` vars for cache tuning
- `HTTP_CLIENT_*` vars for HTTP client tuning
- `WEB_RATE_LIMIT_*` vars for rate limiting

**Secrets location:**
- `.env` files via `symfony/dotenv` (not committed)
- No secret manager integration

## Webhooks & Callbacks

**Incoming:**
- None built-in; handled via Slim routes (`#[GetMapping]`, `#[PostMapping]`, etc.)

**Outgoing:**
- HTTP client configurable for any external API calls
- No built-in webhook delivery system

---

*Integration audit: 2026-03-27*
