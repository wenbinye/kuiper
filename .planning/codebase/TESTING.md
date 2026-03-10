# 测试模式

**分析日期:** 2026-03-03

## 测试框架

**运行器:**
- PHPUnit 11.0+
- 配置: `phpunit.xml`
- 引导: `vendor/autoload.php`
- 启用颜色
- 源码跟踪: `<source>` 包含 `src/` 目录

**断言库:**
- PHPUnit 断言（`assertEquals`、`assertInstanceOf` 等）
- `kuiper\TestCase` 中的自定义断言（目前为空基类）

**运行命令:**
```bash
./vendor/bin/phpunit                      # 运行所有测试
./vendor/bin/phpunit --testsuite unit    # 仅运行单元测试
./vendor/bin/phpunit --testsuite integration  # 仅运行集成测试
./vendor/bin/phpunit --coverage-html coverage  # 生成覆盖率报告
```

## 测试文件组织

**位置:**
- 测试在 `tests/` 目录中
- 与 `src/` 平行结构（如 `tests/di/` 对应 `src/di/`）
- Fixtures 在 `tests/fixtures/` 目录中
- 测试数据在 `tests/data/` 目录中（如果存在）

**命名:**
- 测试文件: `*Test.php` 后缀（如 `ConfigurationTest.php`）
- 测试类: 继承 `kuiper\TestCase`（继承 PHPUnit 的 `TestCase`）
- 测试方法: `test*` 前缀或描述性 camelCase

**结构:**
```php
namespace kuiper\di;

use kuiper\TestCase;
use PHPUnit\Framework\MockObject;

class ConfigurationTest extends TestCase
{
    protected function setUp(): void
    {
        // 测试设置
    }

    protected function tearDown(): void
    {
        // 测试清理
    }

    public function testBeanConfiguration(): void
    {
        // 测试实现
    }
}
```

## 测试结构

**套件组织:**
- 单元测试: 专注于单个组件
- 集成测试: 测试组件交互
- 无单独的 E2E 测试套件（仅 PHPUnit）
- 测试按功能/域在 `tests/` 子目录中分组

**模式:**
- 在 `setUp()` 和 `tearDown()` 中进行设置/清理
- 通过构造函数或 setter 进行依赖注入
- 测试之间的测试状态隔离
- 模拟外部依赖

## 模拟

**框架:**
- PHPUnit 内置的 MockObject 框架
- 无额外的模拟库

**模式:**
```php
private function createMock(ClassLoader::class): ClassLoader
{
    return $this->createMock(ClassLoader::class);
}

// 模拟方法调用
$mock->expects($this->once())
     ->method('method')
     ->with($this->equalTo('argument'))
     ->willReturn('result');
```

**模拟对象:**
- 外部服务（数据库、API）
- 文件系统操作
- 时间相关函数
- 具有副作用的复杂对象

**不模拟对象:**
- 您自己的类（除非测试特定行为）
- 值对象
- 简单数据结构
- 正在测试的组件

## Fixtures 和工厂

**测试数据:**
- fixtures 目录中的简单 PHP 对象
- 无专用测试工厂框架
- 在测试中内联创建数据
- 基于文件的测试的临时目录

**示例模式:**
```php
// 在测试设置中
$this->cacheDir = sys_get_temp_dir().'/kuiper-test-'.uniqid();
$driver = new FileDriver(['dir' => $this->cacheDir, 'ttl' => 3600]);

// 在清理中
if (is_dir($this->cacheDir)) {
    // 清理文件和目录
}
```

## 覆盖率

**要求:** 最低 80% 覆盖率（由 TDD 要求暗示）

**查看覆盖率:**
```bash
./vendor/bin/phpunit --coverage-html coverage
```
- HTML 报告在 `coverage/` 目录中生成
- 启用源代码跟踪
- 除 80% 外无特定行覆盖率规则

**覆盖率目标:**
- 关键: 控制器、业务逻辑、错误处理
- 重要: 配置解析、验证
- 不太关键: 简单的 getter/setter、工具
- 不需要: 生成的代码、vendor 覆盖

## 测试类型

**单元测试:**
- 范围: 单个方法/类
- 隔离: 模拟外部依赖
- 速度: 快（每个测试毫秒级）
- 示例:
  - `ConfigurationTest`
  - `SwooleTableCacheTest`
  - `AttributeTest`

**集成测试:**
- 范围: 组件交互
- 隔离: 实际依赖（尽可能）
- 速度: 较慢（每个测试秒级）
- 设置/清理: 更复杂
- 示例:
  - 数据库连接测试
  - 缓存集成测试
  - DI 容器配置测试

**E2E 测试:**
- 此代码库中未实现
- 将测试完整的用户流程
- 将使用外部测试框架（Selenium、Pest 等）

## 常见模式

**异步测试:**
- 不适用（PHP 测试中无 async/await）
- 所有测试方法使用 `test` 前缀
- 使用 PHPUnit 的约束匹配测试回调

**错误测试:**
```php
public function testInvalidConfiguration(): void
{
    $this->expectException(InvalidAttribute::class);
    $this->expectExceptionMessage('it is an abstract class');

    // 应该抛出异常的代码
    $this->expectException(ReflectionException::class);
}
```

**性能测试:**
- 测试中的特定性能断言
- 示例: `assertLessThan(0.01, $duration, 'clear() 应该非常快');`
- 关键路径的微基准测试

**设置模式:**
- 带有唯一 ID 的临时目录
- 在 tearDown 中清理文件 fixtures
- 创建具有特定期望的模拟对象
- 集成测试的容器配置

**数据提供器:**
- 在现有代码库中不常用
- 对参数化测试有用
- 可以添加用于测试边缘情况

---

*测试分析: 2026-03-03*
