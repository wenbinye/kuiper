# Testing Patterns

**Analysis Date:** 2026-03-27

## Test Framework

**Runner:**
- PHPUnit 11.0 (`phpunit/phpunit: ^11.0`)
- Config: `phpunit.xml` in project root
- Bootstrap: `vendor/autoload.php`

**Assertion Library:**
- PHPUnit built-in assertions
- Prophecy integration via `phpspec/prophecy-phpunit: ^2.0`
- Mockery for some tests: `mockery/mockery: ^1.6`

**Run Commands:**
```bash
./vendor/bin/phpunit                           # Run all tests
./vendor/bin/phpunit tests/di/ConfigurationTest.php  # Single file
./vendor/bin/phpunit --filter testMethodName   # Single test method
./vendor/bin/phpunit --coverage-html coverage   # With coverage report
./vendor/bin/phpunit --testsuite unit           # Specific suite
./vendor/bin/phpunit --testsuite integration   # Integration tests
php -n -c tests/fixtures/php.ini vendor/bin/phpunit  # Without Swoole
```

## Test File Organization

**Location:**
- Unit tests: `tests/{module}/` (e.g., `tests/di/`, `tests/serializer/`)
- Integration tests: `tests/integration/{module}/`
- Swoole tests: `tests/swoole/`
- Documentation validation: `tests/Documentation/`
- Fixtures: `tests/{module}/fixtures/` or `tests/integration/{module}/fixtures/`

**Naming:**
- Test files: `*Test.php`
- Test classes: `{ClassName}Test`
- Test methods: `test{method name}()` or `test{Scenario}()`
- Integration test classes: `{Feature}Test` (e.g., `AdvancedTest`, `ControllerTest`)

**Structure:**
```
tests/
├── TestCase.php                    # Base class (empty, extends PHPUnit\Framework\TestCase)
├── di/
│   ├── ConfigurationTest.php       # Unit tests
│   └── fixtures/                   # Test fixtures
├── integration/
│   └── di/
│       ├── AdvancedTest.php        # Integration tests
│       └── fixtures/
├── swoole/
│   └── pool/
│       └── fixtures/
```

## Test Structure

**Base Class:**
```php
namespace kuiper;

use PHPUnit\Framework\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    //
}
```

**Typical Test Method Pattern:**
```php
public function testNormalizeString(): void
{
    $result = $this->serializer->normalize('hello');
    $this->assertSame('hello', $result);
}
```

**Setup/Teardown:**
```php
protected function setUp(): void
{
    parent::setUp();
    // Initialize test fixtures
}

protected function tearDown(): void
{
    // Cleanup
    parent::tearDown();
}

public static function setUpBeforeClass(): void
{
    // Class-level setup (e.g., eval() to create test interfaces)
}
```

**Error Testing Pattern:**
```php
public function testCreateWithNonExistentInterface(): void
{
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('Interface NonExistentInterface does not exist');

    BeanAwareInjection::create('NonExistentInterface');
}
```

## Mocking

**Mock Framework:** PHPUnit's built-in `createMock()` (primary), Mockery (secondary)

**Mocking Patterns:**
```php
// PHPUnit MockObject
public function testConstructorWithValidLevel(): void
{
    $mockLogger = $this->createMock(LoggerInterface::class);
    $logger = new Logger($mockLogger, LogLevel::INFO);
    $this->assertInstanceOf(Logger::class, $logger);
}

// Mock with property union type
private LoggerInterface|MockObject $mockLogger;

// Prophecy integration
use Prophecy\PhpUnit\ProphecyTrait;
```

**ClassLoader Mocking:**
```php
private function createBuilder(): ContainerBuilder
{
    $classLoader = $this->createMock(ClassLoader::class);
    $config = Config::create([]);

    return new ContainerBuilder($classLoader, $config);
}
```

**Eval-based Interface Creation:**
```php
public static function setUpBeforeClass(): void
{
    eval('namespace kuiper\\di\\tests; interface ValidAwareInterface { public function setService(TestServiceInterface $service): void; }');
    eval('namespace kuiper\\di\\tests; interface TestServiceInterface { }');
}
```

**What to Mock:**
- External services (HTTP clients, databases)
- PSR interfaces (LoggerInterface, ContainerInterface, CacheInterface)
- ClassLoader for DI tests
- Value objects (DateTime) with real instances

**What NOT to Mock:**
- Domain objects that are the subject of the test
- Simple value types (strings, arrays, primitives)
- Private helpers that are fast and deterministic

## Fixtures and Factories

**Test Data Classes:**
- Located in `tests/{module}/fixtures/` or `tests/integration/{module}/fixtures/`
- Simple classes with hardcoded test data
- Naming: `{Purpose}Data.php` or `{ClassName}.php`

**Example Fixtures:**
```php
// tests/di/fixtures/Bar.php
class Bar
{
    public function __construct(public string $name) {}
}

// tests/integration/web/fixtures/UserService.php
class UserService
{
    private array $users = [1 => ['id' => 1, 'name' => 'John']];

    public function find(int $id): array
    {
        return $this->users[$id] ?? ['id' => $id, 'name' => 'Unknown'];
    }
}
```

**Configuration Fixtures:**
```php
// tests/di/fixtures/BeanConfiguration.php
class BeanConfiguration
{
    #[Bean]
    public function bar(): Bar
    {
        return new Bar('bar');
    }

    #[Bean('otherBar')]
    public function otherBar(): Bar
    {
        return new Bar('other');
    }
}
```

## Integration Tests

**Integration Test Pattern:**
```php
class AdvancedTest extends TestCase
{
    private ?ClassLoader $classLoader = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->classLoader = new ClassLoader();
        $this->classLoader->setPsr4('kuiper\\integration\\di\\fixtures\\', __DIR__.'/fixtures/');
    }

    public function testConfigurationDependsOn(): void
    {
        $config = Config::create(['application' => ['name' => 'test']]);
        $builder = new ContainerBuilder($this->classLoader, $config);
        $builder->useAttributes(true);
        $builder->addConfiguration(new AdvancedRepositoryConfiguration());
        $container = $builder->build();

        $userRepository = $container->get(UserRepository::class);
        $this->assertInstanceOf(UserRepository::class, $userRepository);
    }
}
```

**Web Integration Tests:**
- Use `Slim\Psr7\Factory\ServerRequestFactory` for request creation
- Use `Slim\Psr7\Factory\ResponseFactory` for response creation
- Test controller resolution, routing, middleware

## Coverage

**Requirements:** Not formally enforced (no minimum %)

**Configuration:**
```xml
<source>
    <include>
        <directory>src</directory>
    </include>
</source>
```

**View Coverage:**
```bash
./vendor/bin/phpunit --coverage-html coverage
```

## Test Types

**Unit Tests:**
- Test individual classes in isolation
- Mock all dependencies
- Located in `tests/{module}/`
- Fast execution, no external dependencies

**Integration Tests:**
- Test component interactions
- Located in `tests/integration/`
- May use real DI container
- Slower execution, more realistic scenarios

**Documentation Tests:**
- Validate code examples in documentation
- Located in `tests/Documentation/`
- Ensure docs stay in sync with API

**Swoole Tests:**
- Conditional tests (require Swoole extension)
- Located in `tests/swoole/`
- Connection pool, coroutine, concurrency tests

## Common Patterns

**Async/Deferred Testing:**
```php
// tests/run-with-coroutine.php - Bootstrap for coroutine tests
```

**Performance Assertions:**
```php
public function testNormalizeLargeArray(): void
{
    $data = range(1, 10000);
    $start = microtime(true);
    $result = $this->serializer->normalize($data);
    $time = microtime(true) - $start;

    $this->assertSame($data, $result);
    $this->assertLessThan(0.1, $time, 'Large array normalization should be fast');
}
```

**Boundary Testing:**
```php
public function testFromJsonWithEmptyString(): void
{
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('JSON string cannot be empty');
    $this->serializer->fromJson('', 'string');
}

public function testFromJsonWithTooLargeJson(): void
{
    $largeJson = str_repeat('a', 11_000_000); // > 10MB
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('exceeds maximum size');
    $this->serializer->fromJson($largeJson, 'string');
}
```

**Enum Testing:**
```php
use kuiper\helper\EnumHelper;

public function testEnumValues(): void
{
    $this->assertEquals(['pending', 'active', 'deleted'], EnumHelper::values(Priority::class));
}
```

**Anonymous Classes in Tests:**
```php
$controller = new class extends AbstractController {
    #[GetMapping('/')]
    public function index(): string
    {
        return 'Hello';
    }
};
```

---

*Testing analysis: 2026-03-27*
