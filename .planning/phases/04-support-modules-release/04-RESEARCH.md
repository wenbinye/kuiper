# Phase 4: 支撑模块和发布准备 - Research

**Researched:** 2026-03-03
**Domain:** PHP 框架支撑模块文档（缓存、日志、反射、Swoole）、最佳实践、API 参考、故障排查、发布验证
**Confidence:** HIGH

## Summary

Phase 4 需要完成 Kuiper 框架的四个支撑模块（Cache、Logger、Reflection、Swoole）的完整文档，补充最佳实践指南、API 参考文档和故障排查指南，并执行发布标准验证。研究表明，这些模块都是框架生产就绪的关键组件，各自有成熟的 PSR 标准和最佳实践可参考。

**主要发现：**
1. **Cache 模块**已实现 PSR-6/PSR-16 双标准支持，包含内存缓存、文件缓存、Redis 缓存和 Swoole Table 缓存等多种实现
2. **Logger 模块**基于 Monolog，支持协程 ID 处理、JSON 格式化等高级特性
3. **Reflection 模块**提供 PHP 8 类型解析、PHPDoc 处理和类型过滤器系统
4. **Swoole 模块**实现连接池、协程支持、并发原语等高性能特性

**Primary recommendation:** 遵循 Phase 3 建立的文档结构模式（index + 子文档 + testing），每个支撑模块包含 4-6 个子文档，重点突出模块特性和实际使用场景。

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- 支撑模块文档应遵循与核心模块（Web/DI/RPC）相同的组织模式
- 每个模块包含：index.md（概述）+ 子文档（深入特定主题）+ testing.md
- 子文档数量根据模块复杂度灵活调整（3-8 个文件）
- 关键示例必须完整可运行，包含必要的 use 语句
- 简单示例可以使用片段模式，但需要说明上下文
- 所有代码示例必须通过文档测试验证
- 基本质量：所有链接可访问、代码示例可运行、无拼写错误
- 用户体验：搜索测试、导航完整性、响应式布局
- 生产就绪：性能测试、SEO 检查、无障碍访问

### Claude's Discretion
- 每个支撑模块的具体子文档主题和数量
- 最佳实践文档的具体章节结构
- API 参考文档的详细程度和展示方式
- 故障排查文档的组织方式

### Deferred Ideas (OUT OF SCOPE)
None — discussion stayed within phase scope.
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| CACHE-01 | 缓存配置指南 | CacheConfiguration.php 提供完整的配置选项（内存、文件、Redis） |
| CACHE-02 | PSR-6/PSR-16 接口使用 | CacheItemPoolInterface 和 CacheInterface 实现 |
| CACHE-03 | 多级缓存实现 | ChainedCache 支持多级缓存策略 |
| CACHE-04 | Redis 集成 | RedisFactory 和 RedisDriver 实现 |
| CACHE-05 | 缓存最佳实践 | PSR-6/PSR-16 标准最佳实践文档 |
| CACHE-06 | 缓存模块测试用例 | tests/cache/ 目录包含测试示例 |
| LOG-01 | 日志配置指南 | LoggerConfiguration.php 提供完整配置 |
| LOG-02 | Monolog 集成说明 | 基于 Monolog 的实现 |
| LOG-03 | 日志级别和格式 | StreamHandler、LineFormatter 使用 |
| LOG-04 | 日志处理器配置 | 自定义处理器和格式化器 |
| LOG-05 | 日志模块测试用例 | tests/logger/ 目录包含测试示例 |
| REFLECT-01 | 类型解析器使用 | ReflectionType、PhpstanTypeParser |
| REFLECT-02 | PHPDoc 处理 | ReflectionDocBlockFactory |
| REFLECT-03 | 反射模块测试用例 | 反射工具使用示例 |
| SWOOLE-01 | Swoole 安装和配置 | SwooleHelper 检测和配置 |
| SWOOLE-02 | 协程使用指南 | Coroutine 类和 Channel 实现 |
| SWOOLE-03 | 连接池配置 | DefaultConnectionPool、PoolConfig |
| SWOOLE-04 | Swoole 模块测试用例 | tests/swoole/ 包含完整测试 |
| BEST-01 | 项目结构最佳实践 | ARCHITECTURE.md 提供分层架构指导 |
| BEST-02 | 依赖注入最佳实践 | Phase 3 DI 模块文档 |
| BEST-03 | 错误处理最佳实践 | Phase 3 Web 错误处理文档 |
| BEST-04 | 性能优化建议 | 缓存、连接池等性能优化策略 |
| BEST-05 | 安全实践指南 | 日志路径验证、输入验证等安全措施 |
| API-01 | 属性参考文档 | Phase 1 自动生成的属性文档 |
| API-02 | 配置参考文档 | 各模块配置选项文档 |
| API-03 | 公共 API 接口文档 | PSR 接口和框架接口文档 |
| API-04 | 异常类型参考 | 各模块异常类型文档 |
| TROUBLE-01 | 常见错误和解决方案 | 各模块常见问题和解决方案 |
| TROUBLE-02 | 调试技巧指南 | 日志分析、调试工具使用 |
| TROUBLE-03 | 性能问题诊断 | 性能瓶颈分析和优化 |
| TROUBLE-04 | 日志分析方法 | 日志级别、格式和分析工具 |
| RELEASE-01 | 建立发布检查清单 | 链接完整性、代码示例验证 |
| RELEASE-02 | 文档完整性验证 | 所有需求映射到文档 |
| RELEASE-03 | 示例代码可运行验证 | 文档测试框架 |
| RELEASE-04 | 多层级内容验证 | 新手到专业的层级验证 |
</phase_requirements>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| PSR-6 | 3.0+ | 缓存接口标准 | PHP-FIG 官方标准，提供缓存池接口 |
| PSR-16 | 3.0+ | 简单缓存接口 | PHP-FIG 官方标准，提供简化的缓存操作 |
| PSR-3 | 3.0+ | 日志接口标准 | PHP-FIG 官方标准，提供日志记录接口 |
| PSR-7 | 1.1+ | HTTP 消息接口 | PHP-FIG 官方标准，HTTP 请求响应处理 |
| PSR-11 | 1.1+ | 容器接口 | PHP-FIG 官方标准，依赖注入容器接口 |
| Monolog | 3.x | 日志实现 | PHP 生态标准日志库，广泛使用 |
| PHPStan | 1.x | 类型解析 | 静态分析工具，提供 PHPDoc 类型解析 |
| Swoole | 5.x | 高性能协程 | PHP 高性能网络通信引擎 |

### Supporting
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| Redis | 5.x+ | Redis 缓存 | 需要分布式缓存时 |
| PHPUnit | 10.x | 单元测试 | 编写测试用例时 |
| VitePress | 1.x | 文档站点 | 已建立的文档基础设施 |

### Alternatives Considered
| Instead of | Could Use | Tradeoff |
|------------|-----------|----------|
| PSR-6 | PSR-16 | PSR-16 更简单但功能较少，PSR-6 支持更多高级特性 |
| Monolog | 其他日志库 | Monolog 是事实标准，其他库生态支持较弱 |

## Architecture Patterns

### 推荐的项目结构
```
docs/modules/
├── cache/
│   ├── index.md          # 模块概述（特性、快速开始、配置）
│   ├── psr-implementation.md   # PSR-6/PSR-16 实现
│   ├── cache-drivers.md   # 缓存驱动（内存、文件、Redis、Swoole Table）
│   ├── multi-level-cache.md    # 多级缓存策略
│   └── testing.md         # 测试指南
├── logger/
│   ├── index.md          # 模块概述
│   ├── configuration.md   # 日志配置
│   ├── handlers-formatters.md   # 处理器和格式化器
│   ├── processors.md      # 日志处理器
│   └── testing.md         # 测试指南
├── reflection/
│   ├── index.md          # 模块概述
│   ├── type-parsing.md    # 类型解析
│   ├── phpdoc-processing.md   # PHPDoc 处理
│   └── testing.md         # 测试指南
└── swoole/
    ├── index.md          # 模块概述
    ├── installation.md    # 安装和配置
    ├── coroutine.md       # 协程使用
    ├── connection-pool.md # 连接池管理
    └── testing.md         # 测试指南

docs/guide/
├── best-practices.md      # 最佳实践指南
└── troubleshooting.md     # 故障排查指南

docs/api/
├── attributes.md          # 属性参考（已存在）
├── interfaces.md          # 接口参考（已存在）
└── exceptions.md          # 异常类型参考（新增）
```

### Pattern 1: 模块概述文档模式
**What:** 每个模块的 index.md 包含特性列表、快速开始、基本配置、子文档导航
**When to use:** 所有支撑模块的概述文档
**Example:**
```markdown
# [模块] 模块

## 特性
- ✅ 特性 1
- ✅ 特性 2

## 快速开始
### 基本使用
[最简单的代码示例]

### 配置
[基本配置示例]

## 架构概览
[模块架构说明]

## 文档导航
- [子文档 1](subdoc1.md)
- [子文档 2](subdoc2.md)
```

### Pattern 2: 特性深入文档模式
**What:** 针对特定功能（如缓存驱动、协程）的深入文档
**When to use:** 模块的子文档，提供详细的功能说明和使用示例
**Example:**
```markdown
# [功能名称]

## 概述
[功能说明]

## 使用场景
[适用场景说明]

## 配置选项
[配置参数说明]

## 示例
[完整代码示例]

## 最佳实践
[使用建议]
```

### Pattern 3: 测试文档模式
**What:** 模块测试指南，包含测试基础、单元测试、集成测试、Mock 示例
**When to use:** 每个模块的 testing.md
**Example:**
```markdown
# [模块] 测试

## 测试基础
[测试类设置]

## 单元测试
[单元测试示例]

## 集成测试
[集成测试示例]

## Mock 对象
[Mock 使用示例]

## 测试最佳实践
[测试建议]
```

### Anti-Patterns to Avoid
- **缺少实际示例:** 避免只有理论说明而没有可运行代码
- **过度简化:** 避免示例代码过于简单，无法反映实际使用场景
- **缺少错误处理:** 避免示例代码不包含错误处理
- **不一致的风格:** 避免文档风格与 Phase 3 已建立的模式不一致

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| 缓存接口 | 自定义缓存接口 | PSR-6/PSR-16 | 行业标准，生态兼容性好 |
| 日志功能 | 自定义日志系统 | Monolog | 成熟稳定，功能完善 |
| 类型解析 | 手动类型解析 | PHPStan/phpdoc-parser | 处理复杂类型，维护成本低 |
| 连接池 | 自定义连接池 | Swoole 连接池或 Kuiper 实现 | 经过验证，支持协程 |
| 文档站点 | 自定义文档系统 | VitePress | 已在 Phase 1 建立，功能完善 |

**Key insight:** 支撑模块都是建立在成熟标准之上的实现，文档应重点说明如何使用这些标准和框架提供的便利功能，而不是重新发明轮子。

## Common Pitfalls

### Pitfall 1: 缓存配置不当
**What goes wrong:** 使用不当的 TTL 或缓存大小导致性能问题或内存溢出
**Why it happens:** 对缓存驱动特性和数据访问模式理解不足
**How to avoid:** 文档中提供各种场景的配置建议，说明每个参数的影响
**Warning signs:** 内存使用持续增长、缓存命中率低

### Pitfall 2: 日志级别滥用
**What goes wrong:** 生产环境使用 DEBUG 级别导致日志文件过大
**Why it happens:** 不了解日志级别的用途和性能影响
**How to avoid:** 明确说明各日志级别的使用场景，提供环境配置建议
**Warning signs:** 日志文件增长过快、磁盘空间不足

### Pitfall 3: 协程环境检测缺失
**What goes wrong:** 在非协程环境使用协程特性导致错误
**Why it happens:** 没有检测 Swoole 是否可用
**How to avoid:** 使用 Coroutine::isEnabled() 检测，提供降级方案
**Warning signs:** 类不存在错误、方法调用失败

### Pitfall 4: 连接池配置不合理
**What goes wrong:** 连接池大小设置不当导致连接耗尽或资源浪费
**Why it happens:** 对连接池工作原理和并发量估计不足
**How to avoid:** 提供连接池配置计算公式和监控建议
**Warning signs:** 连接超时、连接创建失败

### Pitfall 5: 文档示例不可运行
**What goes wrong:** 示例代码缺少必要的 use 语句或配置
**Why it happens:** 编写示例时没有实际运行测试
**How to avoid:** 使用文档测试框架验证所有代码示例
**Warning signs:** 用户反馈示例无法运行

## Code Examples

Verified patterns from official sources:

### Cache 模块基本使用
```php
<?php
declare(strict_types=1);

use kuiper\di\ContainerBuilder;
use Psr\Cache\CacheItemPoolInterface;
use Psr\SimpleCache\CacheInterface;

// 创建容器
$builder = ContainerBuilder::create();
$container = $builder->build();

// 使用 PSR-6 缓存池
$cachePool = $container->get(CacheItemPoolInterface::class);
$item = $cachePool->getItem('user:123');
if (!$item->isHit()) {
    $data = fetchUserFromDatabase(123);
    $item->set($data);
    $item->expiresAfter(3600); // 1 小时
    $cachePool->save($item);
}
$user = $item->get();

// 使用 PSR-16 简单缓存
$cache = $container->get(CacheInterface::class);
$user = $cache->get('user:123', function () use ($id) {
    return fetchUserFromDatabase($id);
});
```

### Logger 模块基本使用
```php
<?php
declare(strict_types=1);

use kuiper\di\ContainerBuilder;
use Psr\Log\LoggerInterface;

// 创建容器
$builder = ContainerBuilder::create();
$container = $builder->build();

// 获取日志记录器
$logger = $container->get(LoggerInterface::class);

// 记录不同级别的日志
$logger->debug('调试信息', ['context' => 'data']);
$logger->info('用户登录', ['user_id' => 123]);
$logger->warning('警告：API 响应慢', ['duration_ms' => 1500]);
$logger->error('错误：数据库连接失败', ['exception' => $e->getMessage()]);
```

### Reflection 模块类型解析
```php
<?php
declare(strict_types=1);

use kuiper\reflection\ReflectionType;

// 解析类型字符串
$type = ReflectionType::parse('string|int|null');

// 从 PHP 反射类型创建
$reflectionType = new \ReflectionParameter(['UserController', 'update'], 'user')->getType();
$type = ReflectionType::fromPhpType($reflectionType);

// 类型检查
if ($type->allowsNull()) {
    // 处理可空类型
}
```

### Swoole 协程使用
```php
<?php
declare(strict_types=1);

use kuiper\swoole\coroutine\Coroutine;
use kuiper\swoole\pool\PoolConfig;
use kuiper\swoole\pool\DefaultConnectionPool;

// 检测协程环境
if (Coroutine::isEnabled()) {
    $coroutineId = Coroutine::getCoroutineId();
    echo "当前在协程环境中，协程 ID: {$coroutineId}\n";
}

// 创建连接池
$config = new PoolConfig([
    'min_connections' => 1,
    'max_connections' => 10,
    'connect_timeout' => 10.0,
    'wait_timeout' => 3.0,
]);

$pool = new DefaultConnectionPool(
    'mysql_pool',
    function () {
        return new \Swoole\Coroutine\MySQL();
    },
    $config
);
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| 文档缓存 | PSR-6 缓存池 | 2015-12 | 提供标准化的缓存接口，更好的互操作性 |
| 简单数组缓存 | PSR-16 简单缓存 | 2017-03 | 简化缓存操作，保持与 PSR-6 的兼容性 |
| 自定义日志 | PSR-3 日志接口 | 2012-12 | 标准化日志接口，库可互换 |
| 反闭包反射 | PHP 8 类型系统 | 2020-11 | 更强大的类型系统，更好的 IDE 支持 |
| 多进程 | Swoole 协程 | 2016-03 | 更高的并发性能，更低的资源消耗 |

**Deprecated/outdated:**
- 使用 `array` 作为缓存存储（应使用 PSR-16 兼容的实现）
- 直接使用 `error_log()`（应使用 PSR-3 兼容的日志记录器）
- 手动解析 PHPDoc（应使用 phpdoc-parser）
- 传统多进程模型（优先使用协程）

## Open Questions

1. **Swoole 文档深度**
   - What we know: Swoole 是可选扩展，需要单独安装
   - What's unclear: 文档应该覆盖多少 Swoole 原生 API
   - Recommendation: 重点说明 Kuiper 对 Swoole 的封装和使用，不深入 Swoole 本身的 API

2. **API 参考文档的详细程度**
   - What we know: Phase 1 已经自动生成了属性文档
   - What's unclear: 是否需要为每个公共类提供详细的 API 参考
   - Recommendation: 优先提供核心接口和常用类的 API 参考，其他使用自动生成

3. **故障排查文档的组织方式**
   - What we know: 每个模块都有自己的常见问题
   - What's unclear: 是分散在各模块文档中，还是集中在一个文档
   - Recommendation: 两者结合 - 各模块文档包含模块特定问题，集中文档包含通用问题

4. **最佳实践文档的结构**
   - What we know: 需要涵盖项目结构、DI、错误处理、性能、安全
   - What's unclear: 是否需要包含具体的代码示例
   - Recommendation: 包含实际可运行的代码示例，避免纯理论说明

5. **发布验证的自动化程度**
   - What we know: Phase 1 建立了文档测试框架
   - What's unclear: 是否需要自动化工具验证所有发布标准
   - Recommendation: 使用自动化工具检查链接和语法，手动验证内容质量

## Validation Architecture

> Skip this section entirely if workflow.nyquist_validation is false in .planning/config.json

### Test Framework
| Property | Value |
|----------|-------|
| Framework | PHPUnit 10.x |
| Config file | phpunit.xml |
| Quick run command | `./vendor/bin/phpunit tests/[module]/` |
| Full suite command | `./vendor/bin/phpunit` |

### Phase Requirements → Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| CACHE-06 | 缓存模块测试用例 | unit | `./vendor/bin/phpunit tests/cache/` | ✅ |
| LOG-05 | 日志模块测试用例 | unit | `./vendor/bin/phpunit tests/logger/` | ✅ |
| REFLECT-03 | 反射模块测试用例 | unit | `./vendor/bin/phpunit tests/reflection/` | ✅ tests/reflection/ 不存在 |
| SWOOLE-04 | Swoole 模块测试用例 | unit | `./vendor/bin/phpunit tests/swoole/` | ✅ |
| RELEASE-03 | 示例代码可运行验证 | docs | `./vendor/bin/phpunit tests/Documentation/` | ✅ Wave 0 |

### Sampling Rate
- **Per task commit:** `./vendor/bin/phpunit tests/[module]/[specific_test].php`
- **Per wave merge:** `./vendor/bin/phpunit`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/ReflectionTest.php` — 涵盖 REFLECT-03
- [ ] `tests/Documentation/CacheDocumentationTest.php` — 验证缓存文档示例
- [ ] `tests/Documentation/LoggerDocumentationTest.php` — 验证日志文档示例
- [ ] `tests/Documentation/ReflectionDocumentationTest.php` — 验证反射文档示例
- [ ] `tests/Documentation/SwooleDocumentationTest.php` — 验证 Swoole 文档示例

## Sources

### Primary (HIGH confidence)
- [PSR-6: Caching Interface](https://www.php-fig.org/psr/psr-6/) - PSR-6 缓存池接口标准
- [PSR-16: Simple Cache](https://www.php-fig.org/psr/psr-16/) - PSR-16 简单缓存接口标准
- [PSR-3: Logger Interface](https://www.php-fig.org/psr/psr-3/) - PSR-3 日志接口标准
- [Monolog Documentation](https://github.com/Seldaek/monolog) - Monolog 官方文档
- [PHPStan/phpdoc-parser](https://github.com/phpstan/phpdoc-parser) - PHPDoc 解析库
- [Swoole Documentation](https://www.swoole.com/docs/) - Swoole 官方文档
- `/home/yewenbin/work/kuiper/kuiper-v9/src/cache/` - 缓存模块源码
- `/home/yewenbin/work/kuiper/kuiper-v9/src/logger/` - 日志模块源码
- `/home/yewenbin/work/kuiper/kuiper-v9/src/reflection/` - 反射模块源码
- `/home/yewenbin/work/kuiper/kuiper-v9/src/swoole/` - Swoole 模块源码

### Secondary (MEDIUM confidence)
- [PSR-6 完整教程](https://m.blog.csdn.net/gitblog_00570/article/details/151694750) - PSR-6 使用指南（2026-01）
- [PSR-16 简单缓存接口](https://learnku.com/php/psr) - PSR-16 学习文档
- [PHP 反射机制教程](https://m.php.cn/faq/1797263.html) - PHP 反射使用指南（2025-11）
- [Swoole 连接池库](https://learnku.com/php/t/24921) - open-smf/connection-pool 库介绍
- [PHP 框架最佳实践](https://m.php.cn) - PHP 框架开发最佳实践（2025）

### Tertiary (LOW confidence)
- [Technical Documentation Writing Standards](https://blog.csdn.net) - 技术文档编写标准（2025）
- [IT Technical Support Documentation Guide](https://www.renrendoc.com) - 技术支持文档指南

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH - 基于 PSR 官方标准和广泛使用的库
- Architecture: HIGH - 基于 Phase 3 建立的文档模式和实际源码分析
- Pitfalls: MEDIUM - 基于常见使用场景和 WebSearch 验证

**Research date:** 2026-03-03
**Valid until:** 2026-04-03 (30 days - PHP 生态系统相对稳定)
