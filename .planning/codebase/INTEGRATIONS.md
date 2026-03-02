# External Integrations

**Analysis Date:** 2026-03-03

## APIs & External Services

**HTTP Client:**
- GuzzleHTTP ^7.10 - Used for RPC client HTTP requests
  - SDK/Client: Guzzle\Http\Client
  - Auth: Support for custom auth headers

**RPC Services:**
- JSON-RPC protocol support
- TCP transport with EOF splitting
- HTTP transport for web-based RPC calls
- Protocol flexibility: configurable via JSONRPC_CLIENT_PROTOCOL

## Data Storage

**Databases:**
- No built-in database support detected
- Framework agnostic - supports any database via PHP-DI integration

**File Storage:**
- Local filesystem only
- No cloud storage SDKs detected

**Caching:**
- Redis (optional) - via ext-redis extension and PHPRedis
  - Connection: Environment variables REDIS_SERVER, REDIS_PORT, REDIS_DATABASE
  - Client: Custom RedisFactory for connection management
- Array cache (in-memory)
- Chain cache implementation for multi-level caching

## Authentication & Identity

**Auth Provider:**
- Custom authentication system via web/security/Auth
- Session-based authentication via Session middleware
- ACL (Access Control List) implementation via Acl/AclInterface
- Custom user identity normalization via UserIdentityNormalizerInterface

**Implementation:**
- @PreAuthorize attribute for method-level security
- @LoginOnly middleware for protected routes
- CSRF protection via CsrfToken middleware
- Custom permission evaluation via PermissionEvaluator

## Monitoring & Observability

**Error Tracking:**
- Custom error handlers
- Monolog integration for structured logging
- Multiple error renderers (JSON, XML, HTML, Plain text)

**Logs:**
- Monolog ^3.9 with various handlers
- Access logging via web/logging/AccessLog
- Request/response logging for JSON-RPC servers
- Configurable log sampling rates
- Structured JSON logging support

## CI/CD & Deployment

**Hosting:**
- No specific hosting platform dependencies
- Swoole support for high-performance deployment
- Traditional PHP-FPM deployment supported

**CI Pipeline:**
- PHP scripts for testing and code quality
- Composer scripts for test execution

## Environment Configuration

**Required env vars:**
- APP_ENV - Application environment
- APP_NAME - Application name
- JSONRPC_CLIENT_PROTOCOL - RPC protocol (default: http)
- REDIS_SERVER, REDIS_PORT, REDIS_DATABASE - Redis configuration
- WEB_* - Web application configuration flags

**Secrets location:**
- .env file support via Symfony/Dotenv
- No hardcoded secrets detected

## Webhooks & Callbacks

**Incoming:**
- JSON-RPC endpoint support
- HTTP request handling via Slim 4
- Multiple transport protocols (TCP, HTTP)

**Outgoing:**
- RPC client with configurable transporters
- HTTP client via Guzzle for external API calls
- Support for retry and circuit breaker patterns

---

*Integration audit: 2026-03-03*
