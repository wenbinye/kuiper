---
phase: 07-rpc-request-response-http-message
plan: '01'
subsystem: rpc
tags: [rpc, psr-7, message, refactor]

# Dependency graph
requires: []
provides:
  - RpcRequestInterface - 独立 RPC 请求接口，不依赖 PSR-7
  - RpcResponseInterface - 独立 RPC 响应接口，不依赖 PSR-7
  - RpcServerRequestInterface - 服务端请求接口
  - RpcRequest - 独立实现类
  - RpcResponse - 独立实现类
  - RpcServerRequest - 独立实现类
affects: [jsonrpc, transporter]

# Tech tracking
tech-stack:
  added: []
  patterns:
    - 独立 RPC 消息接口设计 - 不依赖 PSR-7 HTTP Message
    - 不可变对象模式 - withXxx() 方法返回新实例
    - RPC 特有方法 - getEndpoint(), serialize(), getServiceLocator() 等

key-files:
  created: []
  modified:
    - src/rpc/message/RpcRequestInterface.php
    - src/rpc/message/RpcResponseInterface.php
    - src/rpc/message/RpcRequest.php
    - src/rpc/message/RpcResponse.php
    - src/rpc/message/RpcServerRequest.php

key-decisions:
  - "移除 PSR-7 依赖 - RpcRequestInterface 和 RpcResponseInterface 不再 extends RequestInterface/ResponseInterface"
  - "完全移除 - 不保留 getHttpRequest()/getHttpResponse() 方法"
  - "新增方法 - 添加 getEndpoint(), withEndpoint(), serialize(), getServiceLocator(), getParameters() 等 RPC 特有方法"

patterns-established:
  - "独立接口设计 - RPC 消息接口应该只包含 RPC 特有方法，不依赖 HTTP 协议"

requirements-completed: [RPC-REFACTOR-01, RPC-REFACTOR-02, RPC-REFACTOR-03, RPC-REFACTOR-04]

# Metrics
duration: 6min
completed: 2026-03-16
---

# Phase 7 Plan 1: RPC 消息接口重构 Summary

**RPC 消息接口不再依赖 PSR-7，成为独立的 RPC 请求/响应接口**

## Performance

- **Duration:** 6 min
- **Started:** 2026-03-16T04:04:05Z
- **Completed:** 2026-03-16T04:10:36Z
- **Tasks:** 6
- **Files modified:** 14

## Accomplishments

- 重构 RpcRequestInterface 为独立接口，移除 PSR-7 RequestInterface 继承
- 重构 RpcResponseInterface 为独立接口，移除 PSR-7 ResponseInterface 继承
- 重构 RpcRequest 实现类，移除 PSR-7 委托方法
- 重构 RpcResponse 实现类，移除 PSR-7 委托方法
- 重构 RpcServerRequest 实现类
- 更新 jsonrpc 模块适配新的接口定义

## Task Commits

Each task was committed atomically:

1. **Task 1-6: RPC 消息接口重构** - `777d742` (feat)

**Plan metadata:** `370e37f` (docs: create plan)

## Files Created/Modified

- `src/rpc/message/RpcRequestInterface.php` - 独立 RPC 请求接口
- `src/rpc/message/RpcResponseInterface.php` - 独立 RPC 响应接口
- `src/rpc/message/RpcRequest.php` - RpcRequest 实现类
- `src/rpc/message/RpcResponse.php` - RpcResponse 实现类
- `src/rpc/message/RpcServerRequest.php` - RpcServerRequest 实现类
- `src/jsonrpc/client/JsonRpcRequest.php` - 适配新接口
- `src/jsonrpc/client/JsonRpcRequestFactory.php` - 适配新接口
- `src/jsonrpc/client/SimpleJsonRpcResponseFactory.php` - 适配新接口
- `src/jsonrpc/server/ErrorHandler.php` - 适配新接口
- `src/jsonrpc/server/JsonRpcServerRequest.php` - 适配新接口
- `src/jsonrpc/server/JsonRpcServerResponse.php` - 适配新接口
- `src/jsonrpc/server/JsonRpcServerResponseFactory.php` - 适配新接口

## Decisions Made

- 移除 PSR-7 依赖 - 完全移除 RequestInterface/ResponseInterface 继承
- 不保留 getHttpRequest()/getHttpResponse() 方法
- 新增 RPC 特有方法：getEndpoint(), withEndpoint(), serialize(), getServiceLocator(), getParameters(), getResult(), withResult(), getError(), withError()

## Deviations from Plan

**Auto-fixed Issues**

**1. [Rule 2 - Missing Critical] 更新 jsonrpc 模块适配新接口**
- **Found during:** Task 6 (运行测试验证)
- **Issue:** jsonrpc 模块使用旧的 PSR-7 基于的 RPC 消息类
- **Fix:** 更新 JsonRpcRequest, JsonRpcServerRequest, JsonRpcServerResponse 等类适配新的独立接口
- **Files modified:** src/jsonrpc/client/JsonRpcRequest.php, src/jsonrpc/server/JsonRpcServerRequest.php 等
- **Verification:** 运行 tests/rpc/ 测试通过
- **Committed in:** 777d742 (Task 1-6 commit)

---

**Total deviations:** 1 auto-fixed (1 missing critical)
**Impact on plan:** jsonrpc 模块更新是接口重构的必需部分，确保代码可以正常工作。

## Issues Encountered

- 测试中有 2 个预存在的错误（ContainerBuilder 构造函数问题），与本次重构无关

## Next Phase Readiness

- Transporter 层需要适配新的接口（将在下一个计划中处理）
- RPC 消息接口重构完成，可以继续进行 Transporter 层适配

---
*Phase: 07-rpc-request-response-http-message*
*Completed: 2026-03-16*
