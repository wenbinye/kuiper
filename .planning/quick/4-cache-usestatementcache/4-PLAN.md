# Quick Task 4: cache 作为 UseStatementCache 的属性

## 任务描述

将 `CacheItemPoolInterface` 从 `getUseStatements()` 方法参数移到 `UseStatementCache` 构造函数，使其成为类的属性。

## 当前问题

```php
// 当前：cache 通过方法参数传入
public function getUseStatements(string $filePath, ?CacheItemPoolInterface $cache = null): UseStatementMap
```

每次调用都需要传入 cache，不符合依赖注入原则。

## 目标设计

```php
// 目标：cache 在构造函数中注入
public function __construct(
    ?CacheItemPoolInterface $cache = null,
    ?UseStatementParser $parser = null,
    ?LoggerInterface $logger = null,
)

// 方法签名简化
public function getUseStatements(string $filePath): UseStatementMap
```

## 任务清单

### Task 1: 修改 UseStatementCache 类

**文件**: `src/reflection/resolution/UseStatementCache.php`

**操作**:
1. 添加 `private ?CacheItemPoolInterface $cache` 属性
2. 修改构造函数，添加 `$cache` 参数
3. 修改 `getUseStatements()` 方法，移除 `$cache` 参数
4. 更新 `getFromPersistentCache()` 和 `saveToPersistentCache()` 方法签名

**验证**: `./vendor/bin/phpunit tests/reflection/resolution/UseStatementCacheTest.php`

---

### Task 2: 更新测试文件

**文件**: `tests/reflection/resolution/UseStatementCacheTest.php`

**操作**:
1. 修改测试用例，在构造函数中传入 cache
2. 更新 `getUseStatements()` 调用，移除 cache 参数

**验证**: `./vendor/bin/phpunit tests/reflection/resolution/UseStatementCacheTest.php`

---

### Task 3: 检查并更新其他引用

**操作**:
1. 搜索代码库中所有使用 `UseStatementCache` 的地方
2. 更新构造函数调用和 `getUseStatements()` 调用

**验证**: `./vendor/bin/phpunit tests/`
