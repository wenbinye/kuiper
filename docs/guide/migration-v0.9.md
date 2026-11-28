# v0.8 → v0.9 迁移说明

本文列出 v0.9 相对 v0.8 的**破坏性变更**、**行为变更**与**已删除模块**，以及对应的迁移动作。

- 破坏性变更：接口签名或可见性变化，升级后调用方/实现方需要同步修改。
- 行为变更：签名不变，但运行结果与默认行为不同。

## 一、破坏性 API 变更

### 1. RPC 中间件接口参数收窄

`kuiper\rpc\middleware\MiddlewareInterface::process()` 的第二个参数由
`kuiper\rpc\client\RequestHandlerInterface` 改为 `kuiper\rpc\RpcRequestHandlerInterface`。

```php
// 旧
public function process(RpcRequestInterface $request, \kuiper\rpc\client\RequestHandlerInterface $handler): RpcResponseInterface;

// 新
public function process(RpcRequestInterface $request, \kuiper\rpc\RpcRequestHandlerInterface $handler): RpcResponseInterface;
```

`kuiper\rpc\client\RequestHandlerInterface` 仍然存在（改为继承新接口），**类型标注**可以不改，
但**按旧签名实现**的自定义中间件会在类加载时抛出：

```
Fatal error: Declaration of MyMiddleware::process(...) must be compatible with
MiddlewareInterface::process(...RpcRequestHandlerInterface $handler)
```

迁移动作：把自定义中间件第二个参数类型改为 `\kuiper\rpc\RpcRequestHandlerInterface`。

### 2. `ConnectionInterface::connect()` 更名为 `connectToDatabase()`

```php
$connection->connect();          // 旧
$connection->connectToDatabase(); // 新
```

原因：PHP 8.4 起 `PDO::connect()` 是静态方法，`Connection extends \PDO` 无法再声明同名实例方法。

迁移动作：全局替换 `->connect()` 为 `->connectToDatabase()`；自定义 `ConnectionInterface` 实现类必须同步改名。

### 3. `StatementInterface` 新增 `getLastInsertId(): ?string`

自定义 `StatementInterface` 实现类需要补齐该方法。

### 4. `RpcServerRpcRequestHandler::serve()` 由 public 改为 private

子类覆写不再生效，外部调用 `serve()` 会抛 `Error: Call to private method`。
需要扩展时请改为覆写 `handle()` 或使用中间件。

### 5. `RpcServer` 变为 final

不能再继承。需要定制请使用 `MiddlewareInterface` 组合能力。

### 6. HTTP 客户端异常统一包装

`#[HttpClient]` 代理在连接失败或服务端返回 4xx/5xx 时抛出
`kuiper\http\client\HttpClientException`，原始的 Guzzle 异常通过 `getPrevious()` 取得：

```php
try {
    $client->send();
} catch (\kuiper\http\client\HttpClientException $e) {
    $guzzleException = $e->getPrevious();
}
```

### 7. `HttpProxyClientFactory` 精简

- 删除 `getRpcResponseFactory()`、`getRpcResponseNormalizer()`
- `create()` 返回类型由 `T` 改为 `object`
- 默认响应工厂 `HttpJsonResponseFactory` 已删除，请改用 `#[HttpClient(responseParser: ...)]` 指定自己的实现
- `responseParser` 收到的仍是**传输层响应**（`TransportResponseInterface`，可用 `getContent()` / `getMetadata()`），
  与 v0.8 的 `HttpJsonResponseFactory` 契约一致

### 8. `RpcClient` 属性的 `$name` 提升到父类 `$value`

```php
$attribute = new RpcClient('my-service');
$attribute->name;  // 旧
$attribute->value; // 新
```

### 9. 构造函数签名变化

- `kuiper\db\AbstractCrudRepository::__construct()` 移除了未使用的 `EventDispatcherInterface` 参数
  （手动 `new` 的子类需要同步；DI 自动装配不受影响）。
- `kuiper\db\metadata\MetaModelProperty::createColumn()` 的 `$attributeConverter` 由可空收窄为不可空。
- `kuiper\db\metadata\MetaModelFactory::getEntityClass()` 对不存在的实体类抛
  `MetaModelException`（原为 `ReflectionException`），`catch (\ReflectionException)` 不再命中。

### 10. `ConfigAwareTrait::$config` 改为不可空

`setConfig()` 之前访问 `$this->config` 会抛 `Error: Typed property must not be accessed before initialization`
（原先返回 `null`）。同时，若使用方重新声明 `protected ?ConfigInterface $config = null` 会与 trait 冲突。

### 11. 事件配置不再实现 `Bootstrap`

`kuiper\event\EventConfiguration` 移除了 `implements Bootstrap` 与 `boot()`，
Swoole 启动钩子不再触发；监听器改为在首次 `dispatch()` 时惰性注册。

## 二、行为变更

### RPC 服务定位

客户端在 method 字段里发送的是 `服务名.方法名`（不含命名空间），服务端据此还原服务定位；
需要精确指定版本时可使用 `服务名:版本.方法名` 或 `命名空间:服务名:版本.方法名`。

### TARS RPC 协议（原 `LegacyHttpJsonRpcCodec`）

`LegacyHttpJsonRpcCodec` 已更名为 `TarsHttpJsonRpcCodec`：它的报文格式不是"某个旧版本"，
而是 **TARS RPC 协议在 HTTP 上的定制**（并不符合 JSON-RPC 2.0 规范）。
codec 配置只接受 `tars`（v0.9 曾提供 `v08` / `legacy-v08` 别名，已移除）。

| 能力 | v0.9 行为 |
|---|---|
| `result` | 单返回值直接输出；多返回值输出数组；启用 out 参数时按参数名返回 `{"": ret, "out1": ...}` |
| out 参数（PHP 引用参数） | 服务端回填并随 `result` 返回，客户端代理用 `list()` 回填给调用方；out 参数不出现在请求参数中 |
| `vector<byte>` | 生成为 `kuiper\serializer\BinaryString`，JSON 中被 base64 编码 |
| `error.code` | 使用业务异常 `getCode()`，缺失时回退 `-32603`；严格 JSON-RPC 2.0 请用 `HttpJsonRpcCodec` |

`RpcExecutorInterface` 新增 `executeAll(): array`，返回 `[返回值, ...out 参数]`。
自定义执行器实现需要补上该方法（HTTP 客户端执行器返回 `[返回值]`）。

| 位置 | 旧行为 | 新行为 |
|---|---|---|
| `kuiper\swoole\pool\PoolHelper::call()` | 异常也会 `release()` 归还连接 | 异常时 `discard()` 丢弃连接，避免长驻 worker 复用坏连接 |
| `kuiper\swoole\pool\PoolConfig::$agedTimeout` | `-1`（永不过期） | `300`（连接 5 分钟后回收重建） |
| `kuiper\cache\stash\driver\Ephemeral` | 反序列化固定 `allowed_classes => false` | 默认 `true`（与 symfony/cache 一致），可用 `application.cache.memory.allowed_classes` 收紧 |
| `kuiper\serializer\normalizer\ExceptionNormalizer` | 载荷 `class`/`message`/`code` | 保持不变（曾短暂包含 `file`/`line`，已移除，避免泄露服务器路径） |
| `CACHE_IMPLEMENTATION` | 仅环境变量 | 也可用 `application.cache.implementation` 配置项指定 |
| `kuiper\rpc\server\Service::fromObject()` | 暴露服务类全部 public 方法 | 服务类实现业务接口时，只暴露该接口的方法 |
| `kuiper\rpc\codec\AbstractJsonRpcCodec` | `result` 必须是数组 | 标量 `result` 会被包装为单个返回值 |
| `kuiper\rpc\server\RpcArgumentValidator` | 拒绝引用参数 | 引用参数视为 TARS out 参数，允许并跳过取值校验 |
| RPC 客户端的 `host` / `port` / `path` / `tls` 配置 | 只写进 Guzzle 的 `base_uri`，实际请求固定发往 `http://127.0.0.1:8080` | 解析出的 endpoint 附加到每个请求上，请求 URL 按配置生成（含 path，`tls`/443 走 https） |
| `kuiper\rpc\client\RpcExecutorInterface::execute()` | 只返回方法返回值 | 保持不变；需要 out 参数时用新增的 `executeAll()`（返回 `[返回值, ...out 参数]`） |
| `kuiper\rpc\client\ProxyGenerator` 生成的返回值类型 | 丢掉 `?`（可空返回值被声明成非可空） | 保留 `?` |
| 实现了 `kuiper\web\view\ViewAwareInterface` 的组件 | 视图不会被注入，`ControllerTrait::render()` 调用即报错 | 容器配置里有 `WebConfiguration` 时自动注入 `ViewInterface` |
| RPC 服务端默认报文格式 | v0.8 的 JSON-RPC 服务端即 TARS 报文，部署无需任何 codec 配置 | 默认 `tars`（v0.8 兼容，无需配置）；需要严格 JSON-RPC 2.0 时显式设 `RPC_SERVER_CODEC=default` |
| RPC 报文细节 | v0.8：请求带 `@extended: "1.0"`、`id` 为整数；响应回显 `@extended` 并返回 `[返回值, ...out 参数]`，以 `\r\n` 结尾；错误带 `error.data`（base64 异常） | 完全沿用 v0.8 报文：TARS 客户端请求总是带 `@extended`、id 为整数；服务端按 `@extended` 决定返回完整数组还是单值；错误带 `error.data` |
| RPC 错误响应的 HTTP 状态码 | v0.8：请求级错误 400、业务异常 500 | 统一 200（错误在响应体的 `error` 结构里），两端客户端都不依赖状态码 |
| RPC 客户端默认 `serialization` | `jsonrpc` | `tars`（v0.8 兼容，与服务端默认一致）；需要严格 JSON-RPC 2.0 时配置 `application.rpc.default.serialization = jsonrpc` |
| RPC 客户端地址环境变量 | `JSONRPC_CLIENT_{接口全类名大写}__ENDPOINT` 等（`JsonRpcClientFactory::envOptions()` 只读 `$_ENV`） | 前缀换成 `RPC_{NS}_{SERVICE}__HOST` / `__PORT` / `__PATH` / `__SERIALIZATION`（前缀由 `#[RpcClient(service, ns)]` 决定）；读取合并 `getenv()` 与 `$_ENV`，`php -S` 默认 `variables_order=GPCS` 下进程环境变量不可见，需要 `.env` 或 `EGPCS` |
| 同一接口既做客户端又做服务端 | **互斥**：`JsonRpcClientConfiguration` 跳过 `#[JsonRpcService]` 标注的接口，客户端 definition 不会生成，需改用 `application.jsonrpc.server.services` 配置注册服务端 | 可共存：`#[RpcClient]` 接口与 `#[RpcService]` 实现（`IS_INSTANCEOF` 扫描）互不干扰，同一份生成代码可同时用于两端 |
| HTTP 端口与路径分发 | 一个端口一个 listener：`application.server.ports` 里逐端口指定 `jsonRpcHttpRequestListener`（RPC）或默认网页 handler | 默认单端口按路径分发（`/rpc` 前缀走 JSON-RPC，`application.http.rpc_path` 可改）；设 `application.http.rpc_port`（env `APP_JSONRPC_PORT`）保留 v0.8 的双端口部署方式 |
| 命令行命令注册 | `kuiper\di\attribute\Command`（`kuiper\swoole\Application` 扫描，configure/execute 写法） | Symfony Console 7.1+ 的 `#[AsCommand]` + `__invoke()`，由 `kuiper\console\ConsoleApplicationConfiguration` 注册 |
| `kuiper\web\view\PhpView` | 模板变量名与内部参数同名（如 `name`、`context`）时被顶掉 | 模板变量名不受限制 |

## 三、已删除的模块与类

| 模块 | 说明 |
|---|---|
| `src/resilience/` | 73 个类（重试、断路器、限流状态存储等）整体移除，功能请依赖独立包实现 |
| `src/event/AsyncEventDispatcher`、`AsyncEventTask`、`AsyncEventTaskProcessor` | 异步事件体系移除；`AsyncEventDispatcherInterface` 与 `#[Async]` 仅作为占位保留，已标记 `@deprecated` |
| `kuiper\db\converter\EnumConverter` | 移除；`#[Enumerated]` 保留但不再生效，已标记 `@deprecated` |
| `kuiper\serializer\normalizer\EnumNormalizer` | 由 `PhpEnumNormalizer` 取代 |
| `kuiper\http\client\HttpJsonResponseFactory`、`HttpRpcRequestFactory` | 由 `#[HttpClient]` 执行器模型取代 |
| `kuiper\Application` | 由 `kuiper\runtime\Runtime` + `public/index.php` 入口取代 |
| `kuiper\jsonrpc\attribute\JsonRpcService` | 由 `kuiper\rpc\attribute\RpcService` 取代（tars-generator v0.9 已直接产出新注解） |
| `kuiper\jsonrpc\attribute\JsonRpcClient` | 由 `kuiper\rpc\attribute\RpcClient` 取代；注意 v0.8 的 `ComponentCollection` 按**精确类名**扫描，客户端接口必须用 tars-generator v0.9 重新生成（v0.7 生成的 `#[JsonRpcClient]` 在 v0.9 不可用） |
| `kuiper\jsonrpc\core\BinaryString` | 由 `kuiper\serializer\BinaryString` 取代（取值方法从 `__toString()` 变为 `getData()`） |
| `kuiper\jsonrpc\config\JsonRpcClientConfiguration`、`JsonRpcServerConfiguration` | 由 `kuiper\rpc\RpcClientConfiguration` / `RpcServerConfiguration` 取代（容器配置类名变化，`container.php` 需同步） |

## 四、与 v0.8 的互操作

v0.9 的 TARS 报文与 v0.8 服务协议逐字节对齐，以下结论均经真实进程端到端验证
（v0.9 客户端 ↔ 临时拉起的 v0.8 服务端；v0.8 客户端 ↔ v0.9 ip-server，见
`winwin/ip-server-client` 的 `feature/kuiper-v08-client` 分支与 `docs/migration-v0.8.md`）：

**兼容的部分**

- 报文：v0.8 客户端固定发 `{"id": <int>, "jsonrpc": "2.0", "method": "Svc.m", "params": [...], "@extended": "1.0"}`，
  v0.9 服务端见 `@extended` 即回显并返回完整 `[返回值, ...out 参数]`；
- 业务错误码：`error.code` 两端都使用业务异常的 `getCode()`，升级不改变调用方看到的错误码；
- HTTP 状态码：两端客户端都不依赖状态码（v0.9 恒返回 200，错误在响应体里）。

**唯一的已知差异：`error.data` 的编码格式**

| 方向 | 行为 |
|---|---|
| v0.9 服务端 → v0.9 客户端 | `base64(json{class,message,code})`（v0.9 的 `ExceptionNormalizer`），可还原异常对象 |
| **v0.9 服务端 → v0.8 客户端** | v0.8 客户端按 `base64(serialize(异常对象))` 反序列化，必然失败，回退为抛
  `ServerException($message, $code)`——业务码与消息**正确透传**，但不能还原服务端的原始异常类，
  且运行时会触发一条 `unserialize` notice（预期行为，可忽略） |
| **v0.8 服务端 → v0.9 客户端** | 对称的不兼容：v0.9 客户端解析 `base64(serialize(...))` 失败后同样回退，
  错误码与消息仍透传（已实测：v0.9 客户端调用 v0.8 ip-server 可正常取到业务错误码 `1011400`） |

服务端升级到 v0.9 后，存量 v0.8 客户端无需任何改动即可继续调用；
若调用方依赖 `error.data` 还原异常类，需将调用方也升级到 v0.9 客户端。

## 五、运行时入口

v0.8 的入口是 `kuiper\swoole\Application::run()`（`src/index.php`，命令行与服务器共用，
`#[Command]` 由其扫描注册）；v0.9 统一通过 `SERVER_MODE` 选择运行模式：

```bash
SERVER_MODE=php        # php -S / php-fpm
SERVER_MODE=swoole     # Swoole HTTP 服务器
SERVER_MODE=frankenphp # FrankenPHP worker 模式
```

标准入口：

```php
<?php
// public/index.php
require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return function (Psr\Container\ContainerInterface $container) {
    return $container->get(\kuiper\runtime\MappedRequestHandler::class);
};
```

命令行入口对照：v0.8 的 `kuiper\di\attribute\Command` + `configure()/execute()` 写法，
换成 v0.9 的 Symfony `#[AsCommand]` + `__invoke()`，由 `kuiper\console\ConsoleApplicationConfiguration`
扫描注册到 Symfony Console（v0.8 没有独立的 console 组件，命令与服务器共用一个入口）。

## 六、迁移动作清单

1. 替换 `->connect()` 为 `->connectToDatabase()`。
2. 自定义 RPC 中间件的 `process()` 第二参数改为 `\kuiper\rpc\RpcRequestHandlerInterface`。
3. 自定义 `StatementInterface` 实现类补齐 `getLastInsertId(): ?string`。
4. 检查所有 `#[RpcClient]` / `#[RpcService]` 属性的读取方式（`$name` → `$value`）。
5. 自定义 `ConnectionInterface`、`HttpProxyClientFactory` 子类按新签名调整。
6. 依赖 `src/resilience/` 的代码迁移到独立实现。
7. 依赖 `#[Async]` / `#[Enumerated]` 的代码改为同步实现或新的等价方案。
8. 用 tars-generator v0.9 重新生成客户端/服务端契约（v0.7 生成的 `#[JsonRpcClient]`
   在 v0.9 不存在；换版本后删除 `.tars-gen.cache`）。
9. `container.php` 里的 `JsonRpcClientConfiguration` / `JsonRpcServerConfiguration`
   换成 `RpcClientConfiguration` / `RpcServerConfiguration`。
10. RPC 服务端地址配置迁移：v0.8 的 `application.server.ports` + `jsonRpcHttpRequestListener`
    换成 `application.http.rpc_path` / `rpc_port`；客户端地址环境变量从
    `JSONRPC_CLIENT_*__ENDPOINT` 换成 `RPC_{NS}_{SERVICE}__HOST` 等（或用 winwin/support
    的 `addLegacyRpcClientConfig()` 兼容层转换旧配置）。
11. 命令类从 `kuiper\di\attribute\Command` + `configure()/execute()` 换成
    `#[AsCommand]` + `__invoke()`。
12. 升级后建议执行 `composer update`，并用 `COMPONENT_SCAN_CACHE_TYPE=file` 跑一次冷/热两次启动，
   确认组件扫描缓存路径正常。
