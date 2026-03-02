# Coding Conventions

**Analysis Date:** 2026-03-03

## Naming Patterns

**Files:**
- Classes: PascalCase (e.g., `ContainerBuilder.php`, `SwooleTableCache.php`)
- Test files: `*Test.php` suffix (e.g., `ConfigurationTest.php`, `FileDriverTest.php`)
- Fixtures: `fixtures/` directory with meaningful names
- Configuration: `config.php` and `container.php` at project root

**Functions/Methods:**
- Public methods: camelCase (e.g., `testSetAndGet()`, `createBuilder()`)
- Protected/private methods: camelCase (e.g., `initialize()`, `setUp()`, `tearDown()`)
- Utility functions: camelCase (e.g., `storeData()`, `getData()`)
- Test methods: `test*` prefix or descriptive camelCase

**Variables:**
- Local variables: camelCase (e.g., `$classLoader`, `$container`, `$cacheDir`)
- Instance properties: camelCase with visibility modifier (e.g., `protected ?ServerRequestInterface $request = null;`)
- Constants: UPPER_SNAKE_CASE (e.g., `TTL`, `MAX_SIZE`)
- Static properties: camelCase (e.g., `$configurations`)

**Types:**
- Interfaces: PascalCase with `Interface` suffix (e.g., `ControllerInterface`, `ContainerInterface`)
- Exceptions: PascalCase with `Exception` suffix (e.g., `ReflectionException`, `InvalidAttribute`)
- Attributes: PascalCase (e.g., `Controller`, `Component`, `Configuration`)
- Enums: PascalCase (e.g., `Status`)

## Code Style

**Formatting:**
- Tool: PHP CS Fixer
- Standard: Symfony coding standard (`@Symfony`)
- Key rules enforced:
  - `declare(strict_types=1)` in all files
  - Short array syntax: `[]` instead of `array()`
  - Single-line strings: single quotes preferred
  - Multi-line strings: double quotes
  - Trailing commas in multi-line arrays/parameters
  - Yoda conditions: not used

**File Organization:**
- Header block with copyright notice and license
- Declare strict types as first line after `<?php`
- Namespace declaration
- Use statements sorted alphabetically
- Empty line after namespace
- Class declaration with PHPDoc block
- Empty line after class opening brace
- Methods separated by empty lines
- 1 indentation level (4 spaces) for statements

**PHPDoc Standards:**
- Always include for:
  - Public methods
  - Class properties when not obvious
  - Constants
  - Complex logic blocks
- Format:
  ```php
  /**
   * Description of what the method does.
   *
   * @param Type $param Description
   * @return Type Description
   */
  ```
- Use `@psalm-*` annotations for Psalm-specific types
- Include `@throws` annotations for exceptions
- Use `@deprecated` for deprecated methods

## Import Organization

**Order:**
1. External vendor imports (not in `kuiper\` namespace)
2. Framework imports (`kuiper\*`)
3. Local application imports (`App\*` or `Demo\*`)
4. Relative imports (avoid when possible)

**Path Aliases:**
- No custom aliases configured
- Use absolute imports only
- PSR-4 autoloading with `kuiper\` → `src/`

**Rules:**
- Group imports by namespace
- Sort alphabetically within groups
- No unused imports (enforced by `no_unused_imports`)
- Remove aliased imports (`no_alias_functions` disabled for framework)

## Error Handling

**Patterns:**
- Custom exception hierarchy:
  - `kuiper\exception\Exception` (base)
  - `kuiper\di\exception\InvalidAttribute`
  - `kuiper\serializer\exception\SerializeException`
- Use try-catch blocks for expected failures
- Re-throw exceptions with context when needed
- Chain exceptions with previous exception preservation
- Never silently ignore exceptions (except in specific teardown scenarios)

**Exception Testing:**
- Use `expectException()` and `expectExceptionMessage()` in tests
- Test both success and failure scenarios
- Validate error messages are user-friendly

**Input Validation:**
- Validate at system boundaries:
  - User input from HTTP requests
  - API parameters
  - Configuration values
  - File operations
- Fail fast with descriptive messages
- Use `InvalidArgumentException` for invalid arguments

## Comments

**When to Comment:**
- Complex business logic
- Performance-critical code
- TODO items with developer name/date
- Workarounds for framework limitations
- Complex database queries
- Security-sensitive operations

**JSDoc/TSDoc:**
- Mandatory for all public APIs
- Include parameters, return types, exceptions
- Use clear, concise descriptions
- Example when complex:
  ```php
  /**
   * Creates a new container builder with specified configuration.
   *
   * @param ClassLoader $classLoader The autoloader instance
   * @param ConfigInterface $config Application configuration
   * @return ContainerBuilder Container builder instance
   * @throws ConfigurationException If configuration is invalid
   *
   * @example
   * $builder = ContainerBuilder::create($loader, $config);
   * $builder->addConfiguration(new AppConfiguration());
   */
  ```

## Function Design

**Size:**
- Methods under 50 lines typical
- Extract complex logic to helper methods
- Maximum 100 lines per method
- Single responsibility per method

**Parameters:**
- 3-5 parameters ideal
- Use parameter objects for >3 parameters
- Optional parameters at the end
- Use type hints for all parameters

**Return Values:**
- Single return type per method
- Use `null` for absence, not false (unless boolean)
- Prefer immutable return values
- Always specify return type in signature

## Module Design

**Exports:**
- Classes are primary "export" mechanism
- Use interfaces for contracts
- No global functions except framework helpers
- Private methods as implementation details

**Barrel Files:**
- Not used in this codebase
- Each class imported individually

**Dependency Injection:**
- Use `#[Component]` attribute for services
- Use `#[Bean]` attribute for configuration methods
- Constructor injection preferred
- Interface injection for testability

---

*Convention analysis: 2026-03-03*