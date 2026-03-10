# Phase 6: ReflectionNamespace 缓存配置问题 - Context

**Gathered:** 2026-03-04
**Status:** Ready for planning

<domain>
## Phase Boundary

解决 `ReflectionNamespace` 在组件扫描时的缓存配置问题。当前 `ComponentScanner` 创建 `ReflectionNamespace` 时未传递 `fileCache` 参数，导致无法利用文件缓存提升组件扫描性能。

范围限制：
- 修改 `ComponentScanner` 以支持缓存参数传递
- 修改 `ContainerBuilder` 以支持配置扫描缓存
- 保持完全向后兼容

</domain>

<decisions>
## Implementation Decisions

### 配置方案
- 采用方案 A：让 `ComponentScanner` 构造函数接收可选的 `?CacheItemPoolInterface $fileCache` 参数
- `ContainerBuilder` 提供配置方法将缓存传递给 `ComponentScanner`
- 缓存参数完全可选，不传递时保持现有行为（使用 null）

### 向后兼容
- 所有新参数必须是可选的（nullable 且有默认值 null）
- 不传递缓存时不改变现有行为
- 确保不会破坏任何现有代码

### 文档需求
- 在代码中添加 PHPDoc 注释说明用法
- 在 CLAUDE.md 或相关文档中提供简单配置示例

</decisions>

<code_context>
## Existing Code Insights

### 相关文件
1. **src/reflection/ReflectionNamespace.php** (第 34-52 行)
   - 构造函数已支持 `?CacheItemPoolInterface $fileCache` 参数
   - 缓存逻辑已完整实现（第 122-151 行）

2. **src/di/ComponentScanner.php** (第 50-60 行)
   - `scan()` 方法创建 `ReflectionNamespace` 时没有传递缓存
   - 需要修改构造函数接收缓存参数

3. **src/di/ContainerBuilder.php** (第 330-337 行)
   - `scanComponents()` 方法创建 `ComponentScanner`
   - 需要新增配置方法支持设置扫描缓存

### 需要修改的点
1. `ComponentScanner` 构造函数添加 `$fileCache` 参数
2. `ComponentScanner.scan()` 方法传递缓存给 `ReflectionNamespace`
3. `ContainerBuilder` 新增 `setComponentScanCache()` 或类似方法
4. 修改 `ContainerBuilder.scanComponents()` 传递缓存

### 代码示例

```php
// 修改后的 ComponentScanner
class ComponentScanner
{
    public function __construct(
        private readonly ClassLoader $classLoader,
        private readonly ?CacheItemPoolInterface $fileCache = null,
    ) {}

    public function scan(array $namespaces): void
    {
        $ns = new ReflectionNamespace($this->classLoader, $this->fileCache);
        // ...
    }
}

// 修改后的 ContainerBuilder
class ContainerBuilder
{
    private ?CacheItemPoolInterface $componentScanCache = null;

    public function setComponentScanCache(?CacheItemPoolInterface $cache): self
    {
        $this->componentScanCache = $cache;
        return $this;
    }

    private function scanComponents(): void
    {
        $scanner = new ComponentScanner($this->classLoader, $this->componentScanCache);
        // ...
    }
}
```

</code_context>

<specifics>
## Specific Ideas

- 用户希望简单直接的解决方案，不引入复杂的配置系统
- 保持与现有代码风格一致（使用构造函数注入可选依赖）

</specifics>

<deferred>
## Deferred Ideas

- 缓存过期时间（TTL）配置 — 如果需要，可以作为后续增强
- 禁用缓存的显式开关 — 传递 null 即可禁用，无需额外开关

</deferred>

---

*Phase: 06-reflectionnamespace-filecache-componentscan*
*Context gathered: 2026-03-04*
