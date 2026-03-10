# Summary: cache 作为 UseStatementCache的属性

## 变更内容

### 1. 修改 UseStatementCache 类

**文件**: `src/reflection/resolution/UseStatementCache.php`

**变更**:
- 添加 `private ?CacheItemPoolInterface $cache` 属性
- 修改构造函数，添加 `$cache` 参数
- 简化 `getUseStatements()` 方法签名，移除 `$cache` 参数
- 稡态更新 `getFromPersistentCache()` 和 `saveToPersistentCache()` 方法，使用 `$this->cache`

### 2. 更新测试文件

**文件**: `tests/reflection/resolution/UseStatementCacheTest.php`

**变更**:
- 修改测试方法，在构造函数中传入 cache
- 移除 `getUseStatements()` 调用中的 cache 参数
- 清理未使用的 use 语句

## 验证

```bash
./vendor/bin/phpunit tests/reflection/resolution/UseStatementCacheTest.php
./vendor/bin/phpunit tests/reflection/FqcnResolverIntegrationTest.php
```

所有测试通过。
