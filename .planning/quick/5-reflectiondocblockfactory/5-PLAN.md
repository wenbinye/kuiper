---
phase: quick-5
plan: 5
type: execute
wave: 1
depends_on: []
files_modified:
  - src/reflection/ReflectionDocBlockFactory.php
  - tests/reflection/docblock/ReflectionDocBlockFactoryTest.php
  - tests/reflection/ReflectionDocBlockFactoryCacheTest.php
  - tests/integration/reflection/PhpdocProcessingTest.php
  - tests/integration/reflection/IndexTest.php
  - tests/serializer/ClassMetadataFactoryCacheTest.php
  - docs/modules/reflection/index.md
  - docs/modules/reflection/phpdoc-processing.md
  - docs/modules/reflection/testing.md
autonomous: true
requirements: []
must_haves:
  truths:
    - "ReflectionDocBlockFactory requires two mandatory constructor parameters"
    - "No getInstance() static method exists"
    - "No createInstance() static method exists"
  artifacts:
    - path: "src/reflection/ReflectionDocBlockFactory.php"
      provides: "ReflectionDocBlockFactory with public constructor"
      exports: ["__construct"]
  key_links:
    - from: "src/serializer/Serializer.php"
      to: "ReflectionDocBlockFactory"
      via: "new ReflectionDocBlockFactory()"
      pattern: "new ReflectionDocBlockFactory\\("
---

<objective>
重构 ReflectionDocBlockFactory：移除 getInstance 和 createInstance 静态方法，将构造函数的两个参数改为必填参数。

Purpose: 简化 API 设计，移除单例模式，强制显式依赖注入
Output: 修改后的 ReflectionDocBlockFactory 和所有调用方
</objective>

<execution_context>
@/home/yewenbin/.claude/get-shit-done/workflows/execute-plan.md
@/home/yewenbin/.claude/get-shit-done/templates/summary.md
</execution_context>

<context>
当前 ReflectionDocBlockFactory 实现了单例模式：
- `getInstance()`: 返回全局单例
- `createInstance(cacheMaxSize, useStatementCache)`: 创建新实例
- 私有构造函数：`private function __construct(?int $cacheMaxSize = null, ?UseStatementCache $useStatementCache = null)`

目标设计：
- 公有构造函数：`public function __construct(int $cacheMaxSize, UseStatementCache $useStatementCache)`
- 两个参数都是必填的（无默认值）
- 移除 `getInstance()` 和 `createInstance()` 静态方法
- 移除 `self::$instance` 静态属性

调用方更新：
1. Serializer.php (line 84): `ReflectionDocBlockFactory::getInstance()` → `new ReflectionDocBlockFactory(1000, new UseStatementCache())`
2. 测试文件需要更新为显式创建实例
3. 文档示例需要更新

<interfaces>
<!-- 现有 UseStatementCache 接口 -->
From src/reflection/resolution/UseStatementCache.php:
```php
class UseStatementCache
{
    public function __construct(?CacheItemPoolInterface $cache = null);
    public function getUseStatements(string $filePath): UseStatementMap;
}
```
</interfaces>
</context>

<tasks>

<task type="auto">
  <name>Task 1: 修改 ReflectionDocBlockFactory 类</name>
  <files>src/reflection/ReflectionDocBlockFactory.php</files>
  <action>
重构 ReflectionDocBlockFactory：

1. 移除静态属性：
   - 删除 `private static ?ReflectionDocBlockFactoryInterface $instance = null;`

2. 移除静态方法：
   - 删除 `public static function getInstance(): ReflectionDocBlockFactoryInterface`
   - 删除 `public static function createInstance(int $cacheMaxSize = 1000, ?UseStatementCache $useStatementCache = null): ReflectionDocBlockFactoryInterface`

3. 修改构造函数为公有且参数必填：
```php
public function __construct(
    private readonly int $cacheMaxSize,
    private readonly UseStatementCache $useStatementCache,
) {
    $this->lruCache = new LRUCache($cacheMaxSize);
}
```

4. 移除 `$infiniteCache` 属性和相关逻辑（因为现在 cacheMaxSize 总是必填的）
   - 删除 `private array $infiniteCache = [];`
   - 修改 `setCacheMaxSize()` 方法，如果需要可变大小则抛出异常或移除该方法
   - 修改 `getCached()` 方法，只使用 LRU 缓存
   - 修改 `clearCache()` 方法
   - 修改 `getCacheStats()` 方法，移除 infinite 模式

5. 简化缓存逻辑：
```php
public function clearCache(): void
{
    $this->lruCache->clear();
}

public function getCacheStats(): array
{
    return [
        'mode' => 'lru',
        'size' => $this->lruCache->getSize(),
        'max_size' => $this->lruCache->getMaxSize(),
    ];
}
```
  </action>
  <verify>
    <automated>./vendor/bin/phpunit tests/reflection/docblock/ReflectionDocBlockFactoryTest.php --filter=testCreateInstance 2>&1 | grep -q "Error\|Failed\|InvalidArgumentException" && echo "Expected: getInstance/createInstance removed" || echo "Method still exists or test not found"</automated>
  </verify>
  <done>ReflectionDocBlockFactory 构造函数公有且参数必填，无静态方法</done>
</task>

<task type="auto">
  <name>Task 2: 更新 Serializer.php 调用方</name>
  <files>src/serializer/Serializer.php</files>
  <action>
更新 Serializer.php 中对 ReflectionDocBlockFactory 的调用（约 line 84）：

将：
```php
$reflectionDocBlockFactory ?? ReflectionDocBlockFactory::getInstance(),
```

改为：
```php
$reflectionDocBlockFactory ?? new ReflectionDocBlockFactory(1000, new UseStatementCache()),
```

需要添加 import：
```php
use kuiper\reflection\resolution\UseStatementCache;
```
  </action>
  <verify>
    <automated>./vendor/bin/phpunit tests/serializer/ClassMetadataFactoryCacheTest.php -x</automated>
  </verify>
  <done>Serializer 可以正确创建 ReflectionDocBlockFactory 实例</done>
</task>

<task type="auto">
  <name>Task 3: 更新测试文件</name>
  <files>
    tests/reflection/docblock/ReflectionDocBlockFactoryTest.php
    tests/reflection/ReflectionDocBlockFactoryCacheTest.php
    tests/integration/reflection/PhpdocProcessingTest.php
    tests/integration/reflection/IndexTest.php
    tests/serializer/ClassMetadataFactoryCacheTest.php
  </files>
  <action>
更新所有测试文件中对 ReflectionDocBlockFactory 的调用：

1. **tests/reflection/docblock/ReflectionDocBlockFactoryTest.php**:
   - 移除 `testCreateInstance()` 测试
   - 移除 `testGetInstanceReturnsSingleton()` 测试
   - 修改 `setUp()` 中创建实例：`$this->factory = new ReflectionDocBlockFactory(1000, new UseStatementCache());`
   - 更新 `testCacheWithLRUMode()` 等缓存相关测试

2. **tests/reflection/ReflectionDocBlockFactoryCacheTest.php**:
   - 修改 `setUp()`: `$this->factory = new ReflectionDocBlockFactory(100, new UseStatementCache());`
   - 移除 `testCacheStatsWithInfinite()` 测试（infinite 模式不再存在）
   - 移除 `testCacheModeSwitching()` 测试
   - 更新其他测试以适应新的构造函数

3. **tests/integration/reflection/PhpdocProcessingTest.php**:
   - 修改 `setUp()`: `$factory = new ReflectionDocBlockFactory(1000, new UseStatementCache());`
   - 移除 `testGetFactoryInstance()` 测试（单例测试）
   - 更新 `testCreateInstanceWithCacheLimit()` 测试
   - 更新所有 `$factory = ReflectionDocBlockFactory::getInstance()` 调用

4. **tests/integration/reflection/IndexTest.php**:
   - 移除 `testDocBlockFactorySingleton()` 测试
   - 更新 `testCacheFunctionality()` 中创建实例的方式

5. **tests/serializer/ClassMetadataFactoryCacheTest.php**:
   - 修改 `setUp()`: `$this->reflectionDocBlockFactory = new ReflectionDocBlockFactory(1000, new UseStatementCache());`

需要添加 import：
```php
use kuiper\reflection\resolution\UseStatementCache;
```
  </action>
  <verify>
    <automated>./vendor/bin/phpunit tests/reflection/docblock/ReflectionDocBlockFactoryTest.php tests/reflection/ReflectionDocBlockFactoryCacheTest.php tests/integration/reflection/PhpdocProcessingTest.php tests/integration/reflection/IndexTest.php tests/serializer/ClassMetadataFactoryCacheTest.php</automated>
  </verify>
  <done>所有测试通过，无 getInstance/createInstance 调用</done>
</task>

<task type="auto">
  <name>Task 4: 更新文档</name>
  <files>
    docs/modules/reflection/index.md
    docs/modules/reflection/phpdoc-processing.md
    docs/modules/reflection/testing.md
  </files>
  <action>
更新文档中的代码示例：

1. **docs/modules/reflection/index.md**:
   - 更新约 line 109: `$factory = ReflectionDocBlockFactory::getInstance();` → `$factory = new ReflectionDocBlockFactory(1000, new UseStatementCache());`
   - 更新约 line 278-280: `ReflectionDocBlockFactory::createInstance(cacheMaxSize: 1000)` → `new ReflectionDocBlockFactory(1000, new UseStatementCache())`
   - 更新约 line 299-301: 移除无限制缓存示例
   - 更新约 line 316, 331, 334-335: 所有 getInstance/createInstance 调用
   - 更新最佳实践部分：移除"使用单例工厂"建议

2. **docs/modules/reflection/phpdoc-processing.md**:
   - 更新约 line 29: `$factory = ReflectionDocBlockFactory::getInstance();` → `$factory = new ReflectionDocBlockFactory(1000, new UseStatementCache());`
   - 更新约 line 32-39: 移除 createInstance 示例，改为 new 示例
   - 更新所有其他 getInstance 调用（约 line 51, 89, 138, 186, 234, 297, 351, 540, 571, 614, 645, 706）
   - 添加 import 语句示例

3. **docs/modules/reflection/testing.md**:
   - 更新约 line 352, 473: `$this->factory = ReflectionDocBlockFactory::getInstance();` → `$this->factory = new ReflectionDocBlockFactory(1000, new UseStatementCache());`
   - 更新约 line 764, 785, 802: createInstance 调用

所有文档更新需要：
- 添加必要的 import 语句
- 将 getInstance() 替换为 new ReflectionDocBlockFactory(1000, new UseStatementCache())
- 将 createInstance(cacheMaxSize: X) 替换为 new ReflectionDocBlockFactory(X, new UseStatementCache())
- 移除关于无限缓存模式的说明
  </action>
  <verify>
    <automated>grep -r "getInstance\|createInstance" docs/modules/reflection/ 2>/dev/null | wc -l</automated>
  </verify>
  <done>文档中无 getInstance/createInstance 调用</done>
</task>

</tasks>

<verification>
运行所有测试确保重构成功：
```bash
./vendor/bin/phpunit tests/reflection/ tests/serializer/ tests/integration/reflection/
```
</verification>

<success_criteria>
- [ ] ReflectionDocBlockFactory 构造函数公有，两个必填参数
- [ ] getInstance() 和 createInstance() 静态方法已移除
- [ ] Serializer.php 正确使用 new 创建实例
- [ ] 所有测试通过
- [ ] 文档更新完成，无旧方法调用
</success_criteria>

<output>
完成后创建 `.planning/quick/5-reflectiondocblockfactory/5-SUMMARY.md`
</output>
