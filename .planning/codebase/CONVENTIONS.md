# Coding Conventions

**Analysis Date:** 2026-03-27

## Naming Patterns

**Files:**
- Classes: `PascalCase.php` (e.g., `ContainerBuilder.php`, `BeanAwareInjection.php`)
- Attributes: PascalCase with `Attribute` suffix (e.g., `Component.php`, `Bean.php`)
- Test files: `{ClassName}Test.php` (e.g., `ConfigurationTest.php`)
- Test fixtures: `{ClassName}.php` in `tests/*/fixtures/` directories
- Integration test fixtures: in `tests/integration/{module}/fixtures/`

**Functions:**
- Methods: `camelCase()` (e.g., `build()`, `createContainer()`, `setUp()`)
- Helper functions: snake_case in `src/helper/functions.php` (e.g., `env()`)
- Private utility methods: `_camelCase()` with underscore prefix (e.g., `_parseDependencies()`)

**Variables:**
- Local variables: `$camelCase` (e.g., `$classLoader`, `$componentAttribute`)
- Private/protected properties: `$camelCase` (e.g., `$containerClass`, `$autowiring`)
- Constants: `UPPER_SNAKE_CASE` (e.g., `MAX_RECURSION_DEPTH`, `MAX_JSON_SIZE`)
- Type-hinted properties with union: `$LoggerInterface|MockObject`

**Types:**
- Interfaces: `PascalCase` with `Interface` suffix (e.g., `ContainerInterface`, `NormalizerInterface`)
- Abstract classes: `Abstract` prefix (e.g., `AbstractController`, `AbstractCrudRepository`)
- Exception classes: `Exception` suffix (e.g., `SerializeException`, `PoolException`)
- Traits: `Trait` suffix (e.g., `ComponentTrait`, `PoolStatisticsTrait`)

## Code Style

**Formatting:**
- Tool: PHP-CS-Fixer (Symfony ruleset)
- Config: `.php-cs-fixer.dist.php`
- Short array syntax: `[]` not `array()`
- Strict types: `declare(strict_types=1);` on ALL files
- Multiline method arguments: `ensure_fully_multiline` mode

**Linting:**
- Rules: `@Symfony` + `strict_param`, `declare_strict_types`, `ordered_imports`
- `no_unused_imports: true`
- `no_superfluous_phpdoc_tags: false` (allows descriptive PHPDoc without forcing removal)
- `phpdoc_to_comment: false` (PHPDoc optional)

**Import Organization:**
1. `use` statements for classes/interfaces
2. `use function` for functions
3. `use const` for constants
4. Sorted alphabetically (enforced by `ordered_imports`)
5. Grouped by: vendor, framework, project, local

## PHP Language Features

**Required PHP Version:** 8.1+

**Used Features:**
- PHP 8 Attributes (`#[\Attribute]`) for annotations - PRIMARY configuration mechanism
- Constructor property promotion: `public function __construct(private readonly ?string $name = null)`
- Named arguments: `new Serializer(normalizers: [...])`
- Union types: `string|int`, `?string`
- Intersection types: `LoggerInterface|MockObject`
- First-class callables: `[$object, 'method']` → `$object->method(...)` closure
- Enums: `BackedEnum` for status types
- Match expressions: `match ($type) { ... }`
- Nullsafe operator: `$obj?->method()`
- `mixed` type for truly dynamic values

**Class Modifiers:**
- `final` for attributes and value objects
- `readonly` for immutable properties and classes
- `abstract` for base classes that are not meant to be instantiated directly

## Error Handling

**Exception Strategy:**
- Domain-specific exceptions in `src/{module}/exception/` directories
- Base exceptions extend `\Exception` or `\RuntimeException`
- All exception classes use `final class` modifier
- Custom exceptions for: serialization, DI, web, database, cache, resilience patterns

**Exception Hierarchy:**
```
Exception (or RuntimeException)
├── SerializeException (serializer/)
├── ReflectionException (reflection/)
├── PoolException (swoole/)
├── HttpCsrfTokenException (web/)
├── DataAccessException (db/)
└── CallNotPermittedException (circuit breaker)
```

**Error Patterns:**
```php
// Domain validation with custom exceptions
$this->expectException(TypeException::class);
$this->expectExceptionMessage('does not allow null value');

// Invalid argument checks
throw new \InvalidArgumentException('Interface NonExistentInterface does not exist');

// Runtime errors with context
throw new SerializeException('Maximum recursion depth exceeded');
```

## Logging

**Framework:** Monolog (PSR-3)

**Log Levels Used:**
- `LogLevel::DEBUG` - Detailed debugging info
- `LogLevel::INFO` - Normal operation events
- `LogLevel::WARNING` - Recoverable issues
- `LogLevel::ERROR` - Errors that need attention

**Patterns:**
```php
use Psr\Log\LogLevel;

class Logger implements LoggerInterface
{
    public function log($level, string|\Stringable $message, array $context = []): void
    {
        // Map PSR levels to Monolog levels
    }
}
```

## Comments

**When to Comment:**
- Explain WHY not WHAT
- Document complex type logic with PHPDoc when type inference is insufficient
- Mark non-obvious workarounds with `// Workaround for ...`
- Document known limitations: `// TODO: support X when Y is available`

**PHPDoc Usage:**
- Optional (not enforced by php-cs-fixer)
- Use when beneficial for IDE autocomplete or complex generics
- `@param` and `@return` for complex type hints
- `@throws` for methods that throw documented exceptions

**Chinese Comments:**
- Some tests and integration fixtures use Chinese comments for clarity
- Format: `// 功能描述` or `/** 描述 */`

## Function Design

**Size:** Small and focused, typically 10-50 lines
**Parameters:** Max 5 parameters, prefer configuration objects for more
**Return Values:** Always typed with union types if needed

## Module Design

**Exports:**
- Attributes exported from `src/{module}/attribute/`
- Classes exported from `src/{module}/` root
- Interfaces exported from root with `Interface` suffix
- Configuration classes in dedicated directories

**Namespace Convention:**
```
kuiper\{module}              # Core classes
kuiper\{module}\attribute    # PHP 8 Attributes
kuiper\{module}\exception    # Domain exceptions
kuiper\{module}\{submodule} # Sub-modules
```

**Container Configuration:**
- `src/container.php` for project-level container config
- `src/config.php` for project-level configuration
- Environment variable substitution: `ENV.VAR_NAME`

---

*Convention analysis: 2026-03-27*
