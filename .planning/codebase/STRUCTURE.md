# Codebase Structure

**Analysis Date:** 2026-03-03

## Directory Layout

```
kuiper-v9/
├── demo/                          # Example application
│   ├── src/                      # Demo source code
│   │   ├── config.php             # Application configuration
│   │   ├── container.php          # Container configuration
│   │   ├── FooCommand.php         # Console command example
│   │   └── IndexController.php    # Web controller example
│   ├── public/                   # Web root directory
│   ├── logs/                     # Application logs
│   ├── bin/                      # Binary files
│   └── .vscode/                  # VSCode config
├── src/                          # Framework source code
│   ├── Application.php           # Application entry point (moved?)
│   ├── di/                       # Dependency Injection
│   ├── web/                      # Web framework
│   ├── rpc/                      # RPC framework
│   ├── cache/                    # Caching system
│   ├── logger/                   # Logging system
│   ├── reflection/               # Reflection utilities
│   ├── swoole/                  # Swoole integration
│   ├── serializer/               # Serialization
│   ├── console/                  # Console application
│   ├── db/                      # Database utilities
│   ├── event/                   # Event system
│   ├── helper/                  # Helper utilities
│   ├── http/                    # HTTP client
│   ├── jsonrpc/                 # JSON-RPC
│   ├── resilience/              # Resilience patterns
│   └── runtime/                 # Runtime support
├── tests/                       # Test suite
│   ├── di/                     # DI module tests
│   ├── web/                     # Web module tests
│   ├── rpc/                     # RPC module tests
│   ├── cache/                   # Cache tests
│   ├── logger/                  # Logger tests
│   ├── reflection/              # Reflection tests
│   ├── swoole/                 # Swoole tests
│   ├── serializer/              # Serializer tests
│   └── helper/                  # Helper tests
└── .claude/                     # Claude Code configuration
    └── settings.local.json       # Local settings
```

## Directory Purposes

**src/di/**:
- Purpose: Dependency injection container management
- Contains: Container builder, component scanner, attribute definitions
- Key files: `ContainerBuilder.php`, `ComponentDefinitionSource.php`
- Types: Configuration classes, container utilities

**src/web/**:
- Purpose: HTTP web framework based on Slim 4
- Contains: Controllers, middleware, routing, HTTP handling
- Key files: `WebConfiguration.php`, `AbstractController.php`
- Types: Controllers, middleware, handlers, exceptions

**src/rpc/**:
- Purpose: RPC communication framework
- Contains: Client/server implementation, transporters
- Key files: `RpcClient.php`, `TransporterInterface.php`
- Types: Client, server, transporter, middleware

**src/cache/**:
- Purpose: Multi-level caching system
- Contains: PSR-6/PSR-16 implementations
- Key files: `CacheConfiguration.php`, `ChainCache.php`
- Types: Cache pools, drivers, storage

**src/logger/**:
- Purpose: Structured logging system
- Contains: Log handlers, formatters
- Key files: `LoggerConfiguration.php`, `LogFormatterInterface.php`
- Types: Handlers, formatters, processors

**src/reflection/**:
- Purpose: Type resolution and reflection utilities
- Contains: Type parsers, docblock processors
- Key files: `ReflectionType.php`, `ReflectionDocBlockFactory.php`
- Types: Parsers, resolvers, analyzers

**src/swoole/**:
- Purpose: Swoole integration for high performance
- Contains: Connection pooling, coroutine support
- Key files: `ConnectionPool.php`, `Coroutine.php`
- Types: Pools, coroutines, proxies

**demo/src/**:
- Purpose: Example application showcasing framework features
- Contains: Sample controllers, commands, configuration
- Key files: `IndexController.php`, `FooCommand.php`
- Types: Controllers, commands, configuration

**tests/**:
- Purpose: Comprehensive test suite
- Contains: Unit, integration, and benchmark tests
- Structure: Organized by module with fixtures
- Types: Test classes, fixtures, benchmarks

## Key File Locations

**Entry Points:**
- `demo/src/config.php`: Application configuration
- `demo/src/container.php`: Container setup
- `demo/src/IndexController.php`: Web controller example
- `demo/src/FooCommand.php`: Console command example

**Configuration:**
- `src/di/ContainerBuilder.php`: DI container building logic
- `src/web/WebConfiguration.php`: Web module configuration
- `src/cache/CacheConfiguration.php`: Cache configuration
- `src/logger/LoggerConfiguration.php`: Logger configuration

**Core Logic:**
- `src/di/ContainerBuilder.php`: Dependency injection core
- `src/web/controller/AbstractController.php`: Web controller base
- `src/rpc/client/RpcClient.php`: RPC client implementation
- `src/cache/ChainCache.php`: Multi-level cache

**Testing:**
- `tests/di/`: Dependency injection tests
- `tests/web/`: Web framework tests
- `tests/rpc/`: RPC communication tests
- `tests/cache/`: Cache system tests

## Naming Conventions

**Files:**
- Configuration: `*Configuration.php` (e.g., `WebConfiguration.php`)
- Attributes: `*.php` with class name (e.g., `Controller.php`)
- Exceptions: `*Exception.php` (e.g., `UnauthorizedException.php`)
- Interfaces: `*Interface.php` (e.g., `CacheInterface.php`)
- Tests: `*Test.php` (e.g., `CacheTest.php`)

**Classes:**
- Abstract classes: `Abstract*` (e.g., `AbstractController`)
- Component base: `Component` (base class for attributes)
- Implementations: Plain name matching interface
- Configuration: `*Configuration` implementing `DefinitionConfiguration`

**Methods:**
- Bean definitions: `*Bean()` (e.g., `loggerBean()`)
- Getters/Setters: `get*()` / `set*()` (e.g., `getRequest()`)
- Factory methods: `create*()` (e.g., `createCache()`)
- Test methods: `test*()` (e.g., `testGetUser()`)

**Attributes:**
- Components: `#[Component]`
- Configuration: `#[Configuration]`
- Controllers: `#[Controller]`
- Routes: `#[GetMapping]`, `#[PostMapping]`, etc.
- Beans: `#[Bean]`

## Where to Add New Code

**New Feature Module:**
- Primary code: `src/[feature]/`
- Configuration: `src/[feature]/[Feature]Configuration.php`
- Tests: `tests/[feature]/`
- Attributes: `src/[feature]/attribute/`

**New Controller:**
- Implementation: `demo/src/` or application-specific
- Pattern: Extend `AbstractController`
- Annotations: `#[Controller]` and route attributes
- Dependencies: Inject via constructor

**New Middleware:**
- Location: `src/web/middleware/`
- Interface: Implement middleware interface
- Configuration: Add to `WebConfiguration`
- Usage: Apply to routes or globally

**New Transporter:**
- Location: `src/rpc/transporter/`
- Interface: Implement `TransporterInterface`
- Configuration: Register in RPC configuration
- Usage: Available for RPC clients

**New Cache Implementation:**
- Location: `src/cache/`
- Interfaces: Implement PSR-6/PSR-16
- Configuration: Add to `CacheConfiguration`
- Usage: Available via container injection

**New Configuration Class:**
- Location: Application or module-specific
- Interface: Implement `DefinitionConfiguration`
- Attribute: Use `#[Configuration]`
- Registration: Add to container configuration

**New Test:**
- Location: `tests/[module]/`
- Base: Extend `kuiper\TestCase`
- Pattern: Arrange-Act-Assert structure
- Fixtures: Use `tests/[module]/fixtures/`

## Special Directories

**demo/**:
- Purpose: Example application showcasing framework usage
- Generated: No
- Committed: Yes (part of framework)

**tests/**:
- Purpose: Comprehensive test suite
- Generated: No
- Committed: Yes
- Structure: Mirror of src/ organization

**vendor/**:
- Purpose: Composer dependencies
- Generated: Yes
- Committed: No (in .gitignore)

**logs/** (demo/):
- Purpose: Application runtime logs
- Generated: Yes
- Committed: No (in .gitignore)

---

*Structure analysis: 2026-03-03*
*