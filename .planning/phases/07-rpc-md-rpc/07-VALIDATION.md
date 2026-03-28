# Phase 07 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | PHPUnit 11 |
| **Config file** | phpunit.xml (项目根目录) |
| **Quick run command** | `./vendor/bin/phpunit tests/rpc/` |
| **Full suite command** | `./vendor/bin/phpunit tests/rpc/` |
| **Estimated runtime** | ~30 seconds |

---

## Sampling Rate

- **After every task commit:** Run `find tests/rpc/ -name "*.php" -exec php -l {} \;` (lint) + `./vendor/bin/phpunit tests/rpc/`
- **After every plan wave:** `./vendor/bin/phpunit tests/rpc/`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** ~30 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|------------------|-------------|--------|
| 07-01-01 | 01 | 1 | REQ-01 Message Layer | unit | `php -l src/rpc/message/*.php` | N/A | ⬜ pending |
| 07-02-01 | 02 | 1 | REQ-02 Transport Messages | unit | `php -l src/rpc/transporter/message/*.php` | N/A | ⬜ pending |
| 07-03-01 | 03 | 2 | REQ-03 Codec + Transporter | unit | `./vendor/bin/phpunit tests/rpc/codec/` | N/A | ⬜ pending |
| 07-04-01 | 04 | 2 | REQ-04 Client Core | unit | `./vendor/bin/phpunit tests/rpc/client/` | N/A | ⬜ pending |
| 07-05-01 | 05 | 3 | REQ-05 Middleware + Server | unit | `./vendor/bin/phpunit tests/rpc/middleware/ && tests/rpc/server/` | N/A | ⬜ pending |
| 07-06-01 | 06 | 3 | REQ-06 Integration | integration | `./vendor/bin/phpunit tests/rpc/` | N/A | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [ ] `tests/rpc/` 目录不存在 — 需要创建测试目录结构
- [ ] `tests/rpc/message/RpcRequestTest.php` — 测试不可变操作（withRpcMethod, withEndpoint, withAttribute）
- [ ] `tests/rpc/message/RpcMethodTest.php` — 测试 RpcMethod 的 withArguments/withResult
- [ ] `tests/rpc/message/RpcResponseTest.php` — 测试 RpcResponse 的 withResult/withError
- [ ] `tests/rpc/message/ServiceLocatorTest.php` — 测试 ServiceLocator 的 equals
- [ ] `tests/rpc/transporter/EndpointTest.php` — 测试 fromAddress, fromString, equals
- [ ] `tests/rpc/message/RpcContextTest.php` — 测试 RpcContext 工具类
- [ ] `tests/rpc/transporter/TransportRequestTest.php` — 测试 TransportRequestInterface 实现
- [ ] `tests/rpc/transporter/TransportResponseTest.php` — 测试 TransportResponseInterface 实现

*PHPUnit 11 已通过 composer 安装（`./vendor/bin/phpunit` 可用）。无需额外安装框架。*

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| 端到端 RPC 调用（Client → Server） | REQ-06 | 需要真实网络或 mock 传输层 | 启动 mock server，通过集成测试验证 |
| ProxyGenerator 生成代码正确性 | REQ-05 | 生成代码需要运行时验证 | 生成的类可被 PHP 解释器加载即可 |
| Swoole 协程传输器运行时检测 | REQ-03 | 需要 Swoole 运行时 | `php -r "echo extension_loaded('swoole') ? 'OK' : 'SKIP';"` |

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 30s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
