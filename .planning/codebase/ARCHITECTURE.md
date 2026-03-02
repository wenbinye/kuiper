# Architecture

**Analysis Date:** 2026-03-03

## Pattern Overview

**Overall:** Modular microservice framework with dependency injection container

**Key Characteristics:**
- Attribute-based configuration and component scanning
- PSR standards compliance (HTTP, Cache, Logging)
- Flexible transport layer for RPC communications
- Swoole integration for high-performance async operations
- Component lifecycle management through DI container

## Layers

**Core Framework:**
- Purpose: Foundation for all application functionality
- Location: `src/`
- Contains: DI container, attribute system, configuration management
- Depends on: PHP-DI container, PSR interfaces
- Used by: All framework modules

**Dependency Injection Layer:**
- Purpose: Manages component lifecycle and dependencies
- Location: `src/di/`
- Contains: ContainerBuilder, attribute definitions, component scanning
- Depends on: PHP-DI, Reflection
- Used by: Application bootstrap, configuration classes

**Web Layer:**
- Purpose: HTTP request handling and response generation
- Location: `src/web/`
- Contains: Controllers, middleware, routing, HTTP handling
- Depends on: Slim 4, PSR-7, DI container
- Used by: Web applications, HTTP-based services

**RPC Layer:**
- Purpose: Remote procedure call communication
- Location: `src/rpc/`
- Contains: Client/server implementation, transporters, middleware
- Depends on: PSR interfaces, transport implementations
- Used by: Microservice communication

**Caching Layer:**
- Purpose: Data caching and performance optimization
- Location: `src/cache/`
- Contains: PSR-6/PSR-16 implementations, multi-level caching
- Depends on: Cache drivers, DI container
- Used by: All application components

**Logging Layer:**
- Purpose: Structured logging and monitoring
- Location: `src/logger/`
- Contains: Log handlers, formatters, processors
- Depends on: Monolog, PSR-3
- Used by: All framework components

**Reflection Layer:**
- Purpose: Type resolution and reflection utilities
- Location: `src/reflection/`
- Contains: Type parsers, docblock processors
- Depends on: PHP Reflection
- Used by: DI container, serialization

**Swoole Integration:**
- Purpose: High-performance async operations
- Location: `src/swoole/`
- Contains: Connection pooling, coroutine support
- Depends on: Swoole extension
- Used by: Performance-critical components

## Data Flow

**Application Bootstrap:**

1. Container configuration loaded from `config.php` and `container.php`
2. Component scanning registers all `#[Component]` classes
3. Configuration classes with `#[Configuration]` are processed
4. Bean definitions from `#[Bean]` methods registered
5. Container built with all dependencies resolved

**Request Processing (Web):**

1. HTTP request received
2. Router matches route to controller method
3. Controller instantiated with dependencies from container
4. Middleware chain executes before controller
5. Controller method invoked with request/response
6. Response processed by middleware chain
7. HTTP response sent to client

**RPC Communication:**

1. Client creates request with method and parameters
2. Request serialized and sent via transporter
3. Middleware chain processes request (retries, circuit breakers)
4. Server receives request and routes to service
5. Service method executed with dependencies
6. Response serialized and returned to client

**State Management:**
- Container manages singleton component instances
- Request-scoped components created per request
- Cache layer maintains shared state
- Session state handled by web middleware

## Key Abstractions

**Dependency Injection:**
- `ContainerInterface`: PSR-11 container interface
- `DefinitionConfiguration`: Framework configuration interface
- `Component`: Attribute for marking injectable classes

**Web Framework:**
- `ControllerInterface`: Controller contract
- `AbstractController`: Base controller with request/response support
- `@Controller`, `@GetMapping` etc.: Route definitions

**RPC Framework:**
- `RpcClient`: Client for remote service calls
- `TransporterInterface`: Transport abstraction
- `ServiceDiscoveryInterface`: Service discovery contract

**Caching:**
- `CacheItemPoolInterface`: PSR-6 cache pool
- `CacheInterface`: PSR-16 simple cache
- `ChainCache`: Multi-level cache implementation

## Entry Points

**Console Application:**
- Location: `demo/src/`
- Entry: Symfony Console application with `#[AsCommand]`
- Components: `FooCommand` example command

**Web Application:**
- Location: `demo/src/`
- Entry: `IndexController` with `#[Controller]` and `#[GetMapping]`
- Route: `/` endpoint
- Dependencies: Logger, response handling

**Configuration:**
- Location: `demo/src/config.php` and `demo/src/container.php`
- Purpose: Application configuration and container setup
- Components: Component scan, configuration classes

**Test Suite:**
- Location: `tests/`
- Structure: Organized by module (di, web, rpc, cache, etc.)
- Entry: PHPUnit with custom TestCase base class

## Error Handling

**Strategy:** Centralized error handling with middleware

**Patterns:**
- Web: Error handling middleware with custom exception handlers
- RPC: Retry and circuit breaker middleware
- Container: Exception handling for dependency resolution
- Validation: Input validation at system boundaries

## Cross-Cutting Concerns

**Logging:**
- Monolog-based with custom formatters
- Structured logging with PSR-3
- Context-aware logging in controllers

**Validation:**
- Input validation at middleware level
- Schema-based validation support
- Fail-fast with clear error messages

**Authentication:**
- `@PreAuthorize` attribute for method-level security
- `@LoginOnly` middleware for protected endpoints
- Integration with external auth providers

---

*Architecture analysis: 2026-03-03*
*