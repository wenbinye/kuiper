# RPC 配置参考

RPC 模块分为客户端配置和服务端配置。

## 1. 容器配置

```php
<?php
// src/container.php
return [
    'component_scan' => [
        'App\\rpc',
    ],
    'configuration' => [
        \kuiper\rpc\RpcClientConfiguration::class,
        \kuiper\rpc\RpcServerConfiguration::class,
    ],
];
```

- 客户端需要 `SerializerConfiguration`、`ReflectionConfiguration`（`RpcClientConfiguration` 已声明依赖）
- 服务端需要日志（可选，但推荐）
- `#[RpcClient]` 接口和 `#[RpcService]` 实现类必须在 `component_scan` 命名空间内

## 2. 客户端配置

```php
<?php
// src/config.php
return [
    'application' => [
        'rpc' => [
            'default' => [
                'protocol' => 'http',
                'serialization' => 'jsonrpc',
                'host' => '127.0.0.1',
                'port' => 8080,
                'path' => '/rpc',
                'tls' => false,
            ],
            'services' => [
                [
                    'ns' => 'demo',
                    'service' => 'demo.DemoService',
                    'version' => '1.0',
                    'host' => '10.0.0.10',
                    'port' => 8080,
                    'path' => '/rpc',
                ],
            ],
        ],
    ],
];
```

### 默认配置项

| 配置 | 默认值 | 说明 |
|------|--------|------|
| `protocol` | `http` | 目前只支持 `http` |
| `serialization` | `jsonrpc` | 序列化方式 |
| `host` | `localhost` | 服务地址 |
| `port` | `8080` | 服务端口 |
| `path` | `/rpc` | JSON-RPC 路径 |
| `tls` | `false` | 是否使用 HTTPS |

### 服务级配置

`application.rpc.services` 是数组，每项支持：

| 字段 | 说明 |
|------|------|
| `ns` | 命名空间，必须匹配 |
| `service` | 服务名，必须匹配 |
| `version` | 版本；空值表示通配，精确版本优先 |
| `protocol` | 覆盖默认协议 |
| `host` | 覆盖默认 host |
| `port` | 覆盖默认 port |
| `path` | 覆盖默认 path |
| `tls` | 覆盖默认 tls |

### 环境变量覆盖

格式：

```text
RPC_{NS}_{SERVICE}__{KEY}
```

规则：

- 字母转大写
- `.`、`\`、`-` 替换为 `_`
- KEY 为配置项名，如 `HOST`、`PORT`

示例：

```bash
export RPC_DEMO_DEMOSERVICE__HOST=10.0.0.10
export RPC_DEMO_DEMOSERVICE__PORT=8080
export RPC_DEMO_DEMOSERVICE__TLS=true
```

## 3. 服务端配置

```php
<?php
return [
    'application' => [
        'rpc' => [
            'server' => [
                'codec' => 'default',
                'paths' => ['/', '/rpc'],
                'services' => [
                    'demo.DemoService' => [
                        'class' => \App\rpc\DemoServiceImpl::class,
                        'ns' => 'demo',
                        'version' => '1.0',
                    ],
                ],
                'middleware' => [
                    \App\rpc\middleware\LoggingMiddleware::class,
                ],
            ],
        ],
    ],
];
```

### 服务端配置项

| 配置 | 默认值 | 说明 |
|------|--------|------|
| `codec` | `tars` | `tars`（TARS 报文，与 kuiper v0.8 服务协议一致，`v08` / `legacy-v08` 为历史别名）、`default`（严格 JSON-RPC 2.0） |
| `paths` | `null` | 允许 POST 的路径；`null` 表示任意 POST 路径 |
| `services` | `[]` | 配置方式注册的服务 |
| `middleware` | `[]` | 服务端中间件类名列表 |

`services` 每项支持：

| 字段 | 说明 |
|------|------|
| `class` | 实现类，必填 |
| `implementation` | 实现类，优先于 `class` |
| `service` | 服务名，默认使用数组 key |
| `ns` | 命名空间，默认 `''` |
| `version` | 版本，默认 `1.0` |

### 环境变量

| 环境变量 | 说明 |
|----------|------|
| `RPC_SERVER_CODEC` | 服务端 codec，默认 `tars`（v0.8 兼容，无需配置）；`default` 表示严格 JSON-RPC 2.0 |
| `RPC_SERVER_PATH` | 兼容字段，设置 `application.rpc.server.path` |

> `JsonRpcHttpApplication` 的 POST 路径限制使用 `paths`，而不是 `path`。

## 4. 完整示例

```php
<?php
// src/config.php
use function kuiper\helper\env;

return [
    'application' => [
        'logging' => [
            'path' => dirname(__DIR__).'/logs',
        ],
        'rpc' => [
            'default' => [
                'protocol' => 'http',
                'host' => env('RPC_HOST', '127.0.0.1'),
                'port' => (int) env('RPC_PORT', '8080'),
                'path' => env('RPC_PATH', '/rpc'),
            ],
            'services' => [
                [
                    'ns' => 'demo',
                    'service' => 'demo.DemoService',
                    'version' => '1.0',
                    'host' => env('DEMO_RPC_HOST', '127.0.0.1'),
                ],
            ],
            'server' => [
                'codec' => env('RPC_SERVER_CODEC', 'default'),
                'paths' => ['/', '/rpc'],
                'middleware' => [],
                'services' => [
                    'demo.DemoService' => [
                        'class' => \App\rpc\DemoServiceImpl::class,
                        'ns' => 'demo',
                        'version' => '1.0',
                    ],
                ],
            ],
        ],
    ],
];
```

## 5. 序列化与 DTO

客户端 DTO 序列化依赖 `SerializerInterface`；返回值反序列化依赖：

- 方法 PHP 原生返回类型
- PHPDoc 返回类型（`@return Order[]` 等）

因此建议接口方法声明明确返回类型，复杂数组使用 PHPDoc 标注元素类型。

## 6. 缓存与连接池

RPC 模块本身不配置缓存/连接池，但以下组件会用到：

- `ServiceDiscovery` 中间件使用 PSR-16 缓存
- `PooledTransporter` 使用 `kuiper\swoole\pool` 连接池
- 非 Swoole 环境需要 `kuiper\swoole\PoolConfiguration` 提供 `PoolFactoryInterface`

参考 [连接池](/modules/rpc/connection-pool) 和 [服务发现](/modules/rpc/service-discovery)。
