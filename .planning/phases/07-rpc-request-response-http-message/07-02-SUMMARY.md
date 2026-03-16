---
phase: 07-rpc-request-response-http-message
plan: '02'
subsystem: rpc
tags:
  - rpc
  - transporter
  - psr-7-removal
dependency_graph:
  requires:
    - '07-01'
  provides:
    - RPC-REFACTOR-05
  affects:
    - TransporterInterface
    - AbstractTcpTransporter
    - GuzzleHttpTransporter
    - PooledTransporter
    - ServiceDiscovery
    - NamespaceAsHost
tech_stack:
  added: []
  patterns:
    - RpcRequestInterface 替代 PSR-7 RequestInterface
    - Endpoint 替代 PSR-7 UriInterface
    - serialize() 方法替代 getBody()
key_files:
  created: []
  modified:
    - src/rpc/transporter/TransporterInterface.php
    - src/rpc/transporter/AbstractTcpTransporter.php
    - src/rpc/transporter/GuzzleHttpTransporter.php
    - src/rpc/transporter/PooledTransporter.php
    - src/rpc/client/middleware/ServiceDiscovery.php
    - src/rpc/client/middleware/NamespaceAsHost.php
    - tests/rpc/transporter/SwooleTcpTransporterTest.php
decisions:
  - 'GuzzleHttpTransporter 内部将 RpcRequest 转换为 PSR-7 Request 用于 Guzzle 发送'
  - 'NamespaceAsHost 使用 Endpoint 构造函数直接创建 Endpoint 对象'
metrics:
  duration: 120
  completed_date: '2026-03-16'
  tasks: 6
  files: 7
---

# Phase 7 Plan 2: Transporter 层适配新 RPC 消息接口

## 摘要

适配 Transporter 层以使用新的 RPC 消息接口。修改传输器以使用新的 `serialize()` 和 `getEndpoint()` 方法。

## 完成的任务

| Task | Name | Commit | Files |
|------|------|--------|-------|
| 1 | 更新 TransporterInterface 接口 | ce32776 | src/rpc/transporter/TransporterInterface.php |
| 2 | 更新 AbstractTcpTransporter | 39b757d | src/rpc/transporter/AbstractTcpTransporter.php |
| 3 | 更新 GuzzleHttpTransporter | 8a1c6a0 | src/rpc/transporter/GuzzleHttpTransporter.php |
| 4 | 更新 ServiceDiscovery 中间件 | 20fb2c9 | src/rpc/client/middleware/ServiceDiscovery.php |
| 5 | 更新 NamespaceAsHost 中间件 | 517947b | src/rpc/client/middleware/NamespaceAsHost.php |
| 6 | 修复测试并验证 | bdbdb10 | tests/rpc/transporter/SwooleTcpTransporterTest.php, src/rpc/transporter/PooledTransporter.php |

## 关键变化

1. **TransporterInterface**: `createSession()` 参数从 `RequestInterface` 改为 `RpcRequestInterface`
2. **AbstractTcpTransporter**: 使用 `getEndpoint()` 获取端点，使用 `serialize()` 获取请求体
3. **GuzzleHttpTransporter**: 将 RpcRequest 转换为 PSR-7 Request 用于 Guzzle 发送
4. **PooledTransporter**: 更新为使用 `RpcRequestInterface`
5. **ServiceDiscovery**: 使用 `getEndpoint()` 和 `withEndpoint()` 替代 `getUri()` 和 `withUri()`
6. **NamespaceAsHost**: 使用 `Endpoint` 构造函数直接创建端点对象

## 测试验证

- 所有 RPC transporter 测试通过 (35 tests, 61 assertions)
- 代码风格检查通过

## 偏差

无 - 计划按预期执行。

## 自检

- [x] TransporterInterface 使用 RpcRequestInterface
- [x] AbstractTcpTransporter 使用 serialize() 和 getEndpoint()
- [x] GuzzleHttpTransporter 正确转换 RpcRequest
- [x] PooledTransporter 使用 RpcRequestInterface
- [x] ServiceDiscovery 和 NamespaceAsHost 不再调用 PSR-7 方法
- [x] 代码风格检查通过
- [x] 测试通过
