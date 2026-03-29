# 07-04-SUMMARY: Client 核心 + MiddlewareStack

## 完成状态: 已完成

## 概述

实现了 Client 核心类（DefaultRpcRequestHandler + RpcExecutor + RpcExecutorFactory + 相关接口）和 MiddlewareStack + DelegateRequestHandler + MiddlewareSupport + 中间件工厂基础设施。

## 已创建/更新的文件

### 新建文件
- `src/rpc/client/DefaultRpcRequestHandler.php` - 实现 RequestHandlerInterface，使用 CodecRegistry + Transporter 执行编码/传输/解码
- `src/rpc/client/RpcExecutorFactory.php` - 从 `#[RpcClient]` 属性提取配置，构建 RpcExecutor
- `src/rpc/client/RpcResponseFactoryInterface.php` - 响应工厂接口
- `src/rpc/client/RpcResponseNormalizer.php` - 响应数据归一化
- `src/rpc/middleware/MiddlewareFactoryInterface.php` - 中间件工厂接口
- `src/rpc/middleware/AbstractMiddlewareFactory.php` - 中间件工厂抽象基类
- `tests/rpc/client/DefaultRpcRequestHandlerTest.php` - 3 个测试
- `tests/rpc/client/RpcExecutorTest.php` - 4 个测试
- `tests/rpc/middleware/MiddlewareStackTest.php` - 3 个测试

### 更新文件
- `src/rpc/client/RpcExecutor.php` - 添加 MiddlewareSupport trait，构建 MiddlewareStack
- `src/rpc/middleware/MiddlewareSupport.php` - 实现 `$middlewares` 数组、`addMiddleware()`、`buildMiddlewareStack()` 方法
- `src/rpc/middleware/MiddlewareStack.php` - 实现 `RequestHandlerInterface`，递归中间件链

### 已存在无需修改
- `src/rpc/client/RequestHandlerInterface.php` - 已存在
- `src/rpc/client/RpcExecutorInterface.php` - 已存在
- `src/rpc/client/RpcExecutorFactoryInterface.php` - 已存在
- `src/rpc/client/RpcRequestFactoryInterface.php` - 已存在
- `src/rpc/middleware/DelegateRequestHandler.php` - 已存在
- `src/rpc/middleware/MiddlewareInterface.php` - 已存在

## 验证结果

- PHP lint: 全部通过
- 测试: `tests/rpc/client/DefaultRpcRequestHandlerTest.php` - 3 tests, 13 assertions OK
- 测试: `tests/rpc/client/RpcExecutorTest.php` - 4 tests, 9 assertions OK
- 测试: `tests/rpc/middleware/MiddlewareStackTest.php` - 3 tests, 7 assertions OK

## 架构设计

- `MiddlewareStack` 使用递归方式实现中间件链式调用
- `MiddlewareSupport` trait 提供 `$middlewares` 数组管理 + `buildMiddlewareStack()` 方法
- `DefaultRpcRequestHandler` 从 request 推断 protocol（来自 endpoint）和 serialization（来自 attribute，默认 jsonrpc）
- `RpcExecutorFactory` 从 `#[RpcClient]` 属性读取 service/ns/version/serialization 配置
