# 代码库关注点

**分析日期:** 2026-03-27

## 技术债务

**超长文件（文件行数超过 500 行）:**

- `src/swoole/pool/DefaultConnectionPool.php` (669 行) - 连接池实现过长，职责过重
- `src/db/AbstractCrudRepository.php` (608 行) - CRUD 仓库过于庞大，建议拆分
- `src/db/Statement.php` (547 行) - SQL 语句构建器过大
- `src/web/WebConfiguration.php` (495 行) - Web 配置类过大
- `src/web/session/CacheStoreSession.php` (482 行) - 会话存储实现复杂
- `src/di/ContainerBuilder.php` (464 行) - 容器构建器逻辑复杂

**影响:** 超大文件难以维护，违背"小文件优先"原则（200-400 行最佳）。单测覆盖困难，容易产生隐藏 bug。

**修复路径:** 按职责将大文件拆分为多个小类。例如 `DefaultConnectionPool` 可拆分为池策略、连接工厂、统计等独立类。

---

**过时的弃用方法未移除:**

- `src/helper/Text.php:83` - `startsWith()` 已标记 `@deprecated` 但仍在使用
- `src/helper/Text.php:110` - `endsWith()` 已标记 `@deprecated`

**影响:** 弃用标记存在但不提供替代方法，造成开发者困惑。代码库中可能存在对这些方法的调用。

**修复路径:** 迁移到标准 PHP 函数 `str_starts_with()` / `str_ends_with()`（PHP 8.0+），然后移除弃用方法。

---

**大量 phpstan-ignore 和 SuppressWarnings 注释:**

- `@phpstan-ignore-next-line`: 9 处，主要在 `src/helper/Arrays.php`、`src/serializer/Field.php`
- `@SuppressWarnings`: 5 处，主要在 session 相关类

**影响:** 掩盖了类型安全问题。动态属性赋值和反射调用处的类型推断问题被静默忽略。

**修复路径:** 重构动态赋值逻辑，使用更严格的类型声明；考虑使用 `__set`/`__get` 魔术方法的类型化替代方案。

---

**PHPStan 未配置:**

- 项目根目录无 `phpstan.neon` 或 `phpstan.neon.dist` 配置文件

**影响:** 无法在 CI 中运行静态分析，技术债务随时间累积而不自知。

**修复路径:** 创建 `phpstan.neon` 配置，逐步将忽略的问题修复。

---

## 安全考虑

**PHP `eval()` 使用:**

- `src/swoole/pool/GeneratedClass.php:42` - 使用 `eval()` 定义动态生成的代理类
- `src/resilience/circuitbreaker/CircuitBreakerFactoryImpl.php:61` - 通过 `GeneratedClass::eval()` 调用
- `src/resilience/retry/RetryFactoryImpl.php:48` - 同上
- `src/http/client/HttpProxyClientFactory.php:74` - 同上

**风险:** `eval()` 执行动态生成的代码，如果代码被污染可导致 RCE（远程代码执行）。

**当前缓解:** 代码通过 `ConnectionProxyGenerator` 生成，理论上可控。但 `GeneratedClass` 类本身无任何输入验证。

**修复路径:** 考虑使用 `runkit` 或 OPCache 预编译替代 eval，或严格沙箱化动态生成的代码。

---

**不安全的反序列化:**

- `src/web/session/CacheStoreSession.php:262` - 使用 `unserialize($data, ['allowed_classes' => true])`
- `src/cache/SwooleTableCache.php:108` - 使用 `serialize()` / `unserialize()`
- `src/cache/stash/driver/RedisDriver.php:46` - 使用 `unserialize()`

**风险:** 当 `allowed_classes => true` 时，可通过构造恶意序列化数据触发反序列化 gadget 导致 RCE。

**当前缓解:** `CacheStoreSession` 仅在向后兼容模式（无签名/加密密钥）下使用 `allowed_classes => true`；其他位置使用 `allowed_classes => false`。

**修复路径:** 将 `CacheStoreSession` 中的 `allowed_classes => true` 改为 `allowed_classes => false` 或使用 JSON 序列化替代。

---

**JWT payload 解码无签名验证:**

- `src/web/logging/LogFormatterTrait.php:252` - 直接解码 JWT payload 段，不验证签名

```php
return json_decode(base64_decode($parts[1], true), true);
```

**风险:** 攻击者可伪造 JWT token，payload 部分可被任意篡改。

**当前缓解:** 仅用于日志格式化，不用于认证决策。

**修复路径:** 使用正式的 JWT 库（如 `firebase/php-jwt`）验证签名后再提取 payload。

---

**PHP `extract()` 使用:**

- `src/web/view/PhpView.php:30` - `extract($context, EXTR_SKIP)`

**风险:** 如果 `$context` 数组包含用户可控的键，可能覆盖同名变量导致安全问题。

**当前缓解:** 使用了 `EXTR_SKIP`，防止同名变量覆盖。但 `EXTR_SKIP` 仅跳过已存在的变量，php.ini 中的 `variables_order` 配置的预定义变量仍可能被覆盖。

**修复路径:** 考虑改用 Twig 模板引擎，或显式设置每个变量而非 extract。

---

**目录创建竞态条件:**

- `src/cache/stash/driver/FileDriver.php:37` - `mkdir()` 无原子性保证

```php
if (!is_dir($this->cacheDir) && !mkdir($this->cacheDir, 0755, true) && !is_dir($this->cacheDir)) {
```

**修复路径:** 使用 `mkdir($cacheDir, 0755, true)` 后检查 `is_dir()` 足够，或使用 `Directory` 类创建。

---

## 性能瓶颈

**每次请求重新编译类型验证器:**

- `src/serializer/compiler/CompiledTypeValidator.php:70-89`

类型验证器通过临时文件 + `require` 实现（替代 `eval`），但临时文件检查仅基于文件是否存在，不检查源码变更。生产环境中验证器缓存到 `sys_get_temp_dir()/kuiper_validator_cache/`。

**问题:** 验证器文件永不清理（无 TTL），长期运行后缓存目录可能包含大量过期文件。

**修复路径:** 添加验证器缓存的 TTL 清理机制，或使用 OPcache 共享内存。

---

**每次请求生成新代理类:**

- `src/http/client/HttpProxyClientFactory.php:72-75`
- `src/resilience/circuitbreaker/CircuitBreakerFactoryImpl.php:60-62`
- `src/resilience/retry/RetryFactoryImpl.php:47-49`

每次工厂调用都会生成新的代理类（虽然有 class exists 检查避免重复 eval），但生成代码本身有开销。

**修复路径:** 考虑将生成的代理类持久化到文件，通过 OPcache 预加载。

---

**FileDriver 缓存无锁机制:**

- `src/cache/stash/driver/FileDriver.php:102-129`

使用 `rename()` 实现原子性，但 `rename()` 在跨文件系统时不是原子的。多进程并发写入同一 key 时可能导致数据丢失（后写的进程覆盖先写的）。

**修复路径:** 使用文件锁 `flock()` 保护写操作。

---

## 脆弱区域

**Session 签名时序攻击:**

- `src/web/session/CacheStoreSession.php:346-350`

```php
private function verifySignature(string $data, string $signature): bool
{
    $expected = $this->generateSignature($data);
    return hash_equals($expected, $signature);
}
```

**问题:** 使用了 `hash_equals()`（正确），但整体签名验证流程在解密之前，如果解密失败会抛出异常而非静默忽略。

**修复路径:** 确保解密失败时返回 false 而不是抛出异常，避免信息泄露。

---

**Db Statement 动态方法调用:**

- `src/db/Statement.php` - 使用 `@method` 注解和 `__call` 实现动态查询方法

**问题:** 大量使用 `/** @method */` 注解和 magic method，IDE 和静态分析工具无法完全理解类型。

**修复路径:** 考虑定义明确的接口方法，或使用 builder pattern 替代动态方法。

---

**反射性能:**

- `src/reflection/ReflectionType.php:156` - 返回 null 作为静默失败
- `src/reflection/ReflectionNamespace.php:170, 182, 194` - 多处返回 null

**问题:** 反射操作成本较高，且 null 返回导致调用方需要额外的空值检查。

**修复路径:** 使用缓存层（已有 `LRUCache`）减少重复反射调用；考虑使用 `throw` 替代 null 返回。

---

**CircuitBreaker 配置 Builder 过于复杂:**

- `src/resilience/circuitbreaker/CircuitBreakerConfigBuilder.php` (388 行)
- `src/resilience/circuitbreaker/CircuitBreakerImpl.php` (270 行)

**问题:** 断路器实现复杂，状态机转换逻辑分散在多个方法中。

**修复路径:** 使用有限状态机模式重构，明确状态转换。

---

## 测试覆盖缺口

**缺少覆盖率要求:**

- `phpunit.xml` 无 `<coverage>` 配置

**问题:** 无法在 CI 中强制执行覆盖率门槛，测试可能存在大量未覆盖的边界情况。

**修复路径:** 配置 PHPUnit coverage，设置最低覆盖率门槛（如 80%）。

---

**PHPStan 缺失:**

- 无 phpstan 配置文件

**影响:** 静态分析问题不被自动化检测，技术债务累积。

---

## 依赖风险

**缺少关键 dev dependency 版本追踪:**

- 未检测到 `composer.lock` 或版本锁定说明

**修复路径:** 确保 `composer.lock` 被提交到版本控制。

---

## 已知 TODO/FIXME

- `src/http/client/HttpRpcRequestFactory.php:254` - `// TODO: Add more sink validation?`
- `src/cache/stash/driver/Composite.php:65` - `// TODO: 添加日志记录`

---

*Concerns audit: 2026-03-27*
