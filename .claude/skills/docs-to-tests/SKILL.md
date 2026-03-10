---
name: docs-to-tests
description: 从 Markdown 文档中提取代码示例并生成集成测试。当用户需要从文档生成集成测试、从 README/文档提取示例代码并验证、或需要将文档中的代码示例转为可执行测试时，使用此技能。适用于 PHP 项目，会解析代码块中的 PHP 示例并生成对应的集成测试类。使用场景包括：从文档生成测试、将 README 中的示例转为测试、为文档中的代码示例创建集成测试、验证文档代码示例是否可运行。
compatibility: PHP 项目、Markdown (.md) 文档、使用 PSR-4 自动加载的项目、需要存在 tests/ 目录结构
---

# Docs to Tests Skill

从 Markdown 文档中的 PHP 代码示例生成集成测试。

## 执行步骤

### 1. 发现文档文件

搜索项目中的 Markdown 文档文件：
- `docs/**/*.md`
- `README.md`
- `docs/*.md`

### 2. 提取代码示例

从 Markdown 文件中提取 PHP 代码块（标记为 `php` 或 `php ?` 的代码块）：

```markdown
示例代码块格式：
```php
<?php
// 示例代码
```

如果代码块包含 `<?php` 标签，提取完整代码。
如果代码块不包含 `<?php` 标签，假设它是 PHP 代码片段，自动添加 `<?php` 前缀。
```

### 3. 分析代码用途

分析提取的代码示例，识别：
- 使用的类/命名空间
- 主要功能或 API 调用
- 期望的行为或输出
- 依赖的框架组件（如 DI 容器、Logger 等）

### 4. 生成集成测试

为每个模块文档生成对应的集成测试类：

**输出路径规则：**
- 文档路径：`docs/modules/{module}/index.md` → 测试路径：`tests/integration/{module}/IndexTest.php`
- 如果文档在其他位置，根据文档路径智能推断测试路径

**命名约定：**
- 测试类名：`IndexTest`（对应 index.md）或根据文件名命名
- 命名空间：`kuiper\integration\{module}`
- 继承：`PHPUnit\Framework\TestCase`

**测试类结构：**
```php
<?php

declare(strict_types=1);

namespace kuiper\integration\{module};

use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use kuiper\di\ContainerBuilder;
use kuiper\helper\Config;
use Composer\Autoload\ClassLoader;

/**
 * 验证 {module} 模块文档中代码示例的集成测试
 * 确保文档中的示例始终有效且与API保持一致
 */
class IndexTest extends TestCase
{
    private $container;

    protected function setUp(): void
    {
        parent::setUp();

        // 配置容器和依赖
        $config = Config::create([
            'application' => [
                'name' => '{module}-doc-test',
                // 模块相关配置
            ],
        ]);

        $classLoader = new ClassLoader();
        $builder = new ContainerBuilder($classLoader, $config);
        $builder->addConfiguration(new \kuiper\{module}\{Module}Configuration());

        $this->container = $builder->build();
    }

    /**
     * 测试文档中的 {FeatureName} 示例
     */
    public function test{FeatureName}(): void
    {
        // 从容器获取依赖
        $service = $this->container->get({ServiceClass}::class);

        // 执行文档中的代码示例
        $result = $service->{method}();

        // 断言
        $this->assertInstanceOf({ExpectedClass}::class, $service);
        $this->assertTrue($result);
    }
}

/**
 * 文档示例 {ClassName} 类 - 用于测试
 */
class {ClassName}
{
    // 从文档提取的示例类实现
}
```

### 5. 处理代码依赖

在将代码示例转为测试时：
- **容器配置**：添加 `setUp()` 方法配置 DI 容器，加载模块配置
- **类定义**：将文档中的示例类定义放在测试文件底部，供测试使用
- **依赖注入**：使用容器获取 `LoggerInterface` 等依赖，然后注入到示例类
- **环境隔离**：使用临时目录、内存配置等避免影响生产环境

### 6. 创建测试目录

确保测试目录存在：
```bash
mkdir -p tests/integration/{module}
```

### 7. 避免重复

在生成测试前，检查：
- 是否已存在相同或类似的测试类
- 相同的代码示例是否已被测试过
- 如果有重复，跳过或更新现有测试

## 输出格式

为每个生成的测试输出：
- **文件路径**: `tests/integration/{module}/IndexTest.php`
- **测试类名**: `IndexTest`
- **命名空间**: `kuiper\integration\{module}`
- **来源文档**: `docs/modules/{module}/index.md`
- **包含内容**:
  - 容器配置的 `setUp()` 方法
  - 对应每个代码示例的测试方法
  - 文档中的示例类定义（放在文件底部）

## 示例

### 输入

用户说："从 docs/modules/logger/index.md 生成集成测试"

### 过程

1. 读取 `docs/modules/logger/index.md`
2. 提取 PHP 代码块（UserService、UserRepository、日志级别示例等）
3. 分析代码使用 `LoggerInterface`、`LoggerAwareInterface`、`LoggerFactory`
4. 生成 `tests/integration/logger/IndexTest.php`

### 输出

```php
<?php

declare(strict_types=1);

namespace kuiper\integration\logger;

use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use kuiper\di\ContainerBuilder;
use kuiper\helper\Config;
use kuiper\logger\LoggerFactoryInterface;
use Composer\Autoload\ClassLoader;

/**
 * 验证日志模块文档中代码示例的集成测试
 * 确保文档中的示例始终有效且与API保持一致
 */
class IndexTest extends TestCase
{
    private $container;

    protected function setUp(): void
    {
        parent::setUp();

        // 设置最小化的容器配置来测试日志功能
        $config = Config::create([
            'application' => [
                'name' => 'logger-doc-test',
                'logging' => [
                    'path' => sys_get_temp_dir().'/kuiper-logger-test',
                    'loggers' => [
                        'root' => [
                            'console' => false,
                            'level' => 'debug',
                            'log_file' => 'test-default.log',
                        ],
                    ],
                ],
            ],
        ]);

        $classLoader = new ClassLoader();
        $builder = new ContainerBuilder($classLoader, $config);
        $builder->addConfiguration(new \kuiper\logger\LoggerConfiguration());

        $this->container = $builder->build();
    }

    /**
     * 测试文档中的 UserService 示例 - 构造函数注入 LoggerInterface
     */
    public function testUserServiceWithConstructorInjection(): void
    {
        $userService = new UserService($this->container->get(LoggerInterface::class));

        $userService->createUser('John Doe', 'john@example.com');

        $this->assertInstanceOf(UserService::class, $userService);
        $this->assertNotNull($userService->getLastLogMessage());
    }

    /**
     * 测试文档中的所有 PSR-3 日志级别
     */
    public function testAllPsr3LogLevels(): void
    {
        $logger = $this->container->get(LoggerInterface::class);

        $logger->debug('详细调试信息');
        $logger->info('常规信息');
        $logger->notice('正常但值得注意的事件');
        $logger->warning('警告信息');
        $logger->error('错误信息');
        $logger->critical('严重错误');
        $logger->alert('必须立即采取行动的警报');
        $logger->emergency('系统不可用的紧急情况');

        $this->assertTrue(true);
    }
}

/**
 * 文档示例 UserService 类 - 用于测试构造函数注入 LoggerInterface
 */
class UserService
{
    public function __construct(
        private readonly LoggerInterface $logger
    ) {
    }

    public function createUser(string $name, string $email): void
    {
        $this->logger->info('Creating user', [
            'name' => $name,
            'email' => $email,
        ]);
    }

    public function getLastLogMessage()
    {
        return $this->lastLogMessage;
    }
}
```

## 注意事项

1. **测试框架**：使用 `PHPUnit\Framework\TestCase` 而非 `kuiper\TestCase`
2. **容器配置**：必须在 `setUp()` 中配置容器，加载模块的 Configuration 类
3. **临时路径**：使用 `sys_get_temp_dir()` 避免污染文件系统
4. **示例类位置**：将文档中的示例类放在测试文件底部，而非单独文件（但如果有多个测试文件可能导致类名冲突时，应使用 fixtures 目录，见下文）
5. **命名空间**：测试类命名空间应为 `kuiper\integration\{module}`
6. **依赖注入**：对于需要注入的依赖，先从容器获取再传给示例类
7. **方法命名**：测试方法名应描述测试的场景，如 `testUserServiceWithConstructorInjection`

## 避免类名冲突（fixtures 目录）

当同一模块有多个测试文件时（如 `IndexTest.php` 和 `InjectionModesTest.php`），如果都定义了相同的示例类（如 `User`、`UserService`），会导致 PHP 类名冲突错误。

### 解决方案：使用 fixtures 目录

将示例类移到独立的 fixtures 目录：

**目录结构：**
```
tests/integration/{module}/
├── IndexTest.php
├── InjectionModesTest.php
└── fixtures/
    ├── User.php
    ├── UserService.php
    └── ...
```

**fixtures 类命名空间：**
- 所有 fixtures 类使用：`kuiper\integration\{module}\fixtures`
- 例如：`kuiper\integration\di\fixtures\UserService`

**测试文件引用 fixtures：**
```php
<?php

declare(strict_types=1);

namespace kuiper\integration\di;

use Composer\Autoload\ClassLoader;
use kuiper\di\ContainerBuilder;
use kuiper\helper\Config;
use PHPUnit\Framework\TestCase;

// Fixtures
use kuiper\integration\di\fixtures\CacheInterface;
use kuiper\integration\di\fixtures\Connection;
use kuiper\integration\di\fixtures\Logger;
use kuiper\integration\di\fixtures\OrderService;
use kuiper\integration\di\fixtures\TestAppConfiguration;
use kuiper\integration\di\fixtures\User;
use kuiper\integration\di\fixtures\UserController;
use kuiper\integration\di\fixtures\UserService;

class IndexTest extends TestCase
{
    public function testServiceAnnotation(): void
    {
        $config = Config::create([]);
        $classLoader = new ClassLoader();
        $classLoader->setPsr4(__NAMESPACE__.'\\', __DIR__.'/');
        $builder = new ContainerBuilder($classLoader, $config);
        // 扫描 fixtures 命名空间
        $builder->componentScan([__NAMESPACE__.'\\fixtures']);

        $container = $builder->build();

        $userService = $container->get(UserService::class);
        $this->assertInstanceOf(UserService::class, $userService);
    }
}
```

### fixtures 类文件示例

**tests/integration/di/fixtures/UserService.php：**
```php
<?php

declare(strict_types=1);

namespace kuiper\integration\di\fixtures;

use kuiper\di\attribute\Service;

#[Service]
class UserService
{
    public function createUser(string $name): User
    {
        return new User($name);
    }
}
```

### 何时使用 fixtures 目录

- ✅ 同一模块有多个测试文件
- ✅ 示例类可能在多个测试文件中重复定义
- ✅ 示例类比较复杂，需要独立管理
- ❌ 只有一个测试文件且类名唯一（可直接放在测试文件底部）
