# Testing Patterns

**Analysis Date:** 2026-03-03

## Test Framework

**Runner:**
- PHPUnit 11.0+
- Config: `phpunit.xml`
- Bootstrap: `vendor/autoload.php`
- Colors enabled
- Source tracking: `<source>` includes `src/` directory

**Assertion Library:**
- PHPUnit assertions (`assertEquals`, `assertInstanceOf`, etc.)
- Custom assertions in `kuiper\TestCase` (empty base class for now)

**Run Commands:**
```bash
./vendor/bin/phpunit                      # Run all tests
./vendor/bin/phpunit --testsuite unit    # Run unit tests only
./vendor/bin/phpunit --testsuite integration  # Run integration tests
./vendor/bin/phpunit --coverage-html coverage  # Generate coverage report
```

## Test File Organization

**Location:**
- Tests in `tests/` directory
- Parallel structure to `src/` (e.g., `tests/di/` for `src/di/`)
- Fixtures in `tests/fixtures/` directory
- Test data in `tests/data/` directory (if present)

**Naming:**
- Test files: `*Test.php` suffix (e.g., `ConfigurationTest.php`)
- Test classes: extends `kuiper\TestCase` (extends PHPUnit's `TestCase`)
- Test methods: `test*` prefix or descriptive camelCase

**Structure:**
```php
namespace kuiper\di;

use kuiper\TestCase;
use PHPUnit\Framework\MockObject;

class ConfigurationTest extends TestCase
{
    protected function setUp(): void
    {
        // Test setup
    }

    protected function tearDown(): void
    {
        // Test cleanup
    }

    public function testBeanConfiguration(): void
    {
        // Test implementation
    }
}
```

## Test Structure

**Suite Organization:**
- Unit tests: Focus on individual components
- Integration tests: Test component interactions
- No separate E2E test suite (PHPUnit only)
- Tests grouped by feature/domain in `tests/` subdirectories

**Patterns:**
- Setup/teardown in `setUp()` and `tearDown()`
- Dependency injection via constructor or setters
- Test state isolation between tests
- Mock external dependencies

## Mocking

**Framework:**
- PHPUnit's built-in MockObject framework
- No additional mocking library

**Patterns:**
```php
private function createMock(ClassLoader::class): ClassLoader
{
    return $this->createMock(ClassLoader::class);
}

// Mock method calls
$mock->expects($this->once())
     ->method('method')
     ->with($this->equalTo('argument'))
     ->willReturn('result');
```

**What to Mock:**
- External services (databases, APIs)
- File system operations
- Time-dependent functions
- Complex objects with side effects

**What NOT to Mock:**
- Your own classes (unless testing specific behavior)
- Value objects
- Simple data structures
- Components being tested

## Fixtures and Factories

**Test Data:**
- Simple PHP objects in fixtures directory
- No dedicated test factories framework
- Data created inline in tests
- Temporary directories for file-based tests

**Example Pattern:**
```php
// In test setup
$this->cacheDir = sys_get_temp_dir().'/kuiper-test-'.uniqid();
$driver = new FileDriver(['dir' => $this->cacheDir, 'ttl' => 3600]);

// In teardown
if (is_dir($this->cacheDir)) {
    // Cleanup files and directory
}
```

## Coverage

**Requirements:** 80% minimum coverage (implied by TDD requirement)

**View Coverage:**
```bash
./vendor/bin/phpunit --coverage-html coverage
```
- HTML report generated in `coverage/` directory
- Source code tracking enabled
- No specific line coverage rules beyond 80%

**Coverage Targets:**
- Critical: Controllers, business logic, error handling
- Important: Configuration parsing, validation
- Less critical: Simple getters/setters, utilities
- Not required: Generated code, vendor overrides

## Test Types

**Unit Tests:**
- Scope: Individual methods/classes
- Isolation: Mock external dependencies
- Speed: Fast (milliseconds per test)
- Examples:
  - `ConfigurationTest`
  - `SwooleTableCacheTest`
  - `AttributeTest`

**Integration Tests:**
- Scope: Component interactions
- Isolation: Real dependencies where practical
- Speed: Slower (seconds per test)
- Setup/Teardown: More complex
- Examples:
  - Database connection tests
  - Cache integration tests
  - DI container configuration tests

**E2E Tests:**
- Not implemented in this codebase
- Would test complete user flows
- Would use external test framework (Selenium, Pest, etc.)

## Common Patterns

**Async Testing:**
- Not applicable (no async/await in PHP tests)
- Use `test` prefix for all test methods
- Callbacks tested with PHPUnit's constraint matching

**Error Testing:**
```php
public function testInvalidConfiguration(): void
{
    $this->expectException(InvalidAttribute::class);
    $this->expectExceptionMessage('it is an abstract class');

    // Code that should throw exception
    $this->expectException(ReflectionException::class);
}
```

**Performance Testing:**
- Specific performance assertions in tests
- Example: `assertLessThan(0.01, $duration, 'clear() should be very fast');`
- Microbenchmark tests for critical paths

**Setup Patterns:**
- Temporary directories with unique IDs
- File fixtures cleaned up in tearDown
- Mock objects created with specific expectations
- Container configuration for integration tests

**Data Providers:**
- Not commonly used in existing codebase
- Would be useful for parameterized tests
- Could be added for testing edge cases

---

*Testing analysis: 2026-03-03*