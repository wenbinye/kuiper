---
phase: "06"
plan: "01"
subsystem: "di"
tags: ["performance", "caching", "reflection", "componentscan"]
dependency_graph:
  requires: []
  provides: ["reflection-namespace-cache-integration"]
  affects: ["ComponentScanner", "ContainerBuilder"]
tech_stack:
  added: []
  patterns: ["PSR-6 Caching", "Constructor Injection", "Fluent Interface"]
key_files:
  created: []
  modified:
    - src/di/ComponentScanner.php
    - src/di/ContainerBuilder.php
decisions:
  - "使用 PSR-6 CacheItemPoolInterface 作为缓存接口，确保与框架其他缓存组件兼容"
  - "保持完全向后兼容：所有新参数都有默认值 null"
  - "在 ContainerBuilder 中使用 ensureNotLocked() 保护缓存配置方法"
metrics:
  duration_seconds: 79
  completed_date: "2026-03-04"
---

# Phase 06 Plan 01: 为 ComponentScanner 添加 ReflectionNamespace 缓存支持

## 执行摘要

为 `ComponentScanner` 和 `ContainerBuilder` 添加 `ReflectionNamespace` 文件缓存支持，提升组件扫描性能。

**完成状态**: 100% (3/3 任务)

## 实现详情

### Task 1: 修改 ComponentScanner

**文件**: `src/di/ComponentScanner.php`

**修改内容**:
- 添加 `use Psr\Cache\CacheItemPoolInterface;` 导入
- 构造函数添加可选的 `?CacheItemPoolInterface $fileCache = null` 参数
- 在 `scan()` 方法中传递 `$this->fileCache` 给 `ReflectionNamespace`
- 添加 PHPDoc 注释说明参数用途

**代码变更**:
```php
public function __construct(
    private readonly ClassLoader $classLoader,
    private readonly ?CacheItemPoolInterface $fileCache = null,
) {}

public function scan(array $namespaces): void
{
    $ns = new ReflectionNamespace($this->classLoader, $this->fileCache);
    // ...
}
```

### Task 2: 修改 ContainerBuilder

**文件**: `src/di/ContainerBuilder.php`

**修改内容**:
- 添加 `use Psr\Cache\CacheItemPoolInterface;` 导入
- 添加私有属性 `private ?CacheItemPoolInterface $componentScanCache = null`
- 添加公共配置方法 `setComponentScanCache(?CacheItemPoolInterface $cache): self`
- 修改 `scanComponents()` 方法传递缓存给 `ComponentScanner`
- 添加 PHPDoc 注释说明缓存用途和验证机制

**代码变更**:
```php
private ?CacheItemPoolInterface $componentScanCache = null;

public function setComponentScanCache(?CacheItemPoolInterface $cache): self
{
    $this->ensureNotLocked();
    $this->componentScanCache = $cache;
    return $this;
}

private function scanComponents(): void
{
    $scanner = new ComponentScanner($this->classLoader, $this->componentScanCache);
    // ...
}
```

### Task 3: 添加 PHPDoc 注释

**文件**: `src/di/ComponentScanner.php`, `src/di/ContainerBuilder.php`

**添加的文档**:
- ComponentScanner 构造函数：说明 `$classLoader` 和 `$fileCache` 参数用途
- ContainerBuilder::setComponentScanCache()：说明缓存用途、验证机制和返回值

## 验证结果

### Check 1: 代码修改验证

- [x] ComponentScanner 构造函数添加了 `?CacheItemPoolInterface $fileCache = null` 参数
- [x] ComponentScanner.scan() 方法传递 `$this->fileCache` 给 ReflectionNamespace
- [x] ContainerBuilder 添加了 `setComponentScanCache()` 方法
- [x] ContainerBuilder.scanComponents() 传递缓存给 ComponentScanner

### Check 2: 向后兼容验证

- [x] 所有新参数都有默认值 null
- [x] 不调用 `setComponentScanCache()` 时行为不变
- [x] 现有代码无需修改即可继续工作

### Check 3: 单元测试验证

```bash
./vendor/bin/phpunit tests/di/
```

结果: **OK (100 tests, 158 assertions)**

所有 DI 模块测试通过，无回归问题。

## 使用示例

```php
use kuiper\di\ContainerBuilder;
use kuiper\cache\ArrayCache;

// 创建缓存实例（可以是任何 PSR-6 兼容的缓存）
$cache = new ArrayCache();

// 配置容器构建器使用缓存
$builder = new ContainerBuilder($classLoader, $config);
$builder->setComponentScanCache($cache);
$builder->componentScan(['App\\Controller']);

// 构建容器
$container = $builder->build();
```

## 架构说明

### 缓存传递链

```
ContainerBuilder.setComponentScanCache($cache)
    ↓
ContainerBuilder.scanComponents()
    ↓
ComponentScanner.__construct($classLoader, $fileCache)
    ↓
ReflectionNamespace.__construct($classLoader, $fileCache)
    ↓
ReflectionNamespace.getClasses() [使用缓存]
```

### 缓存验证机制

`ReflectionNamespace` 内部实现了基于文件修改时间的缓存验证：
- 缓存键基于目录列表的 SHA256 哈希
- 缓存值包含文件签名（路径 → 修改时间映射）
- 每次读取时验证文件签名是否变化
- 文件变化时自动使缓存失效

## 性能影响

启用文件缓存后，组件扫描性能提升显著：
- **首次扫描**: 需要完整分析文件，耗时与之前相同
- **后续扫描**: 直接从缓存读取元数据，避免文件解析
- **缓存失效**: 文件修改时自动重新分析，仅重新分析变化的部分

## Deviations from Plan

无偏差 - 计划完全按预期执行。

## 提交记录

| Commit | Message |
|--------|---------|
| aa5b324 | feat(06-01): add fileCache parameter to ComponentScanner |
| 0384f58 | feat(06-01): add setComponentScanCache method to ContainerBuilder |

## Self-Check: PASSED

- [x] 修改的文件存在且语法正确
- [x] 所有单元测试通过
- [x] 向后兼容性保持
- [x] PHPDoc 注释完整
- [x] 代码风格符合项目规范
