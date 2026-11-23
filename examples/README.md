# Kuiper JSON-RPC + FrankenPHP 示例

这个示例演示如何用 [FrankenPHP](https://frankenphp.dev/) 启动一个 Kuiper JSON-RPC Web 服务：

- HTTP 端点：`POST http://localhost:8080/rpc`
- 服务实现：`src/DemoService.php`（通过 `#[RpcService]` 自动注册）
- 协议：JSON-RPC 2.0，method 格式为 `服务名.方法名`

## 目录说明

```
examples/
├── Caddyfile                     # FrankenPHP / Caddy 配置（worker 模式）
├── Dockerfile                    # 基于 dunglas/frankenphp 镜像
├── src/
│   ├── DemoService.php           # JSON-RPC 服务实现
│   ├── JsonRpcMiddleware.php     # 把 POST /rpc 桥接到 RpcServer
│   ├── DemoConfiguration.php     # 中间件 Bean 定义
│   ├── DemoRuntime.php           # FrankenPHP worker 模式 runtime
│   ├── FrankenPhpWorkerRunner.php
│   ├── container.php             # 注册 RpcServerConfiguration
│   └── config.php                # 注册 JSON-RPC 中间件
└── public/index.php              # 入口脚本
```

## 启动方式

### 方式一：本地 FrankenPHP

```bash
# 下载静态二进制（Linux x86_64）
curl -fL -o /tmp/frankenphp \
  https://github.com/php/frankenphp/releases/latest/download/frankenphp-linux-x86_64
chmod +x /tmp/frankenphp

cd examples
/tmp/frankenphp run --config Caddyfile
```

也可以使用 Justfile：

```bash
just serve

# 指定 FrankenPHP 二进制路径和端口
FRANKENPHP=/tmp/frankenphp PORT=18081 just serve
```

### 方式二：Docker

```bash
cd examples
docker build -t kuiper-jsonrpc-demo .
docker run --rm -p 8080:8080 kuiper-jsonrpc-demo
```

### 方式三：PHP 内置服务器（不支持 worker 模式）

```bash
cd examples
php -S 0.0.0.0:8080 -t public public/index.php
```

## 调用示例

```bash
# hello
curl -sS -X POST http://localhost:8080/rpc \
  -H 'Content-Type: application/json' \
  -d '{"jsonrpc":"2.0","method":"demo.DemoService.hello","params":{"name":"Kuiper"},"id":1}'
# {"jsonrpc":"2.0","result":["Hello, Kuiper!"]}

# add
curl -sS -X POST http://localhost:8080/rpc \
  -H 'Content-Type: application/json' \
  -d '{"jsonrpc":"2.0","method":"demo.DemoService.add","params":{"a":2,"b":3},"id":2}'
# {"jsonrpc":"2.0","result":[5]}
```

Kuiper 的 RPC 客户端默认连接 `http://localhost:8080/rpc`，
所以可以直接用 `#[RpcClient(ns: 'demo', service: 'demo.DemoService', version: '1.0')]`
声明的接口调用这个服务。

## 新增服务

在 `src/` 下创建一个类并标注 `#[RpcService]` 即可：

```php
#[RpcService(ns: 'demo', service: 'demo.OrderService', version: '1.0')]
class OrderService
{
    public function createOrder(string $productId, int $count): int
    {
        // ...
    }
}
```

`src/container.php` 中的 `component_scan` 会扫描 `kuiper\demo` 命名空间，
`RpcServerConfiguration` 会把所有 `#[RpcService]` 组件注册到服务注册表。

## Worker 模式说明

`Caddyfile` 中的 `frankenphp { worker { file ./public/index.php } }` 会以
worker 模式常驻运行 `public/index.php`。`DemoRuntime` 检测到
`FRANKENPHP_WORKER` 后使用 `FrankenPhpWorkerRunner`，通过
`frankenphp_handle_request()` 循环处理请求，避免每个请求重新构建容器。

如果使用 `php -S` 或传统 php-fpm，会走 Kuiper 默认的同请求处理流程。
