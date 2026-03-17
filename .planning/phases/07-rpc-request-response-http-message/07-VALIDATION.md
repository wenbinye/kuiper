---
phase: 7
slug: rpc-request-response-http-message
status: draft
nyquist_compliant: false
wave_0_complete: false
created: 2026-03-16
---

# Phase 7 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | PHPUnit |
| **Config file** | phpunit.xml |
| **Quick run command** | `./vendor/bin/phpunit tests/rpc/message/` |
| **Full suite command** | `./vendor/bin/phpunit tests/rpc/` |
| **Estimated runtime** | ~60 seconds |

---

## Sampling Rate

- **After every task commit:** Run `./vendor/bin/phpunit tests/rpc/message/`
- **After every plan wave:** Run `./vendor/bin/phpunit tests/rpc/`
- **Before `/gsd:verify-work`:** Full suite must be green
- **Max feedback latency:** 60 seconds

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|-----------|-------------------|-------------|--------|
| 7-01-01 | 01 | 1 | 接口重构 | unit | `./vendor/bin/phpunit tests/rpc/message/` | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [ ] `tests/rpc/message/RpcRequestInterfaceTest.php` — 新接口测试
- [ ] `tests/rpc/message/RpcResponseInterfaceTest.php` — 新接口测试
- [ ] `tests/rpc/message/RpcServerRequestInterfaceTest.php` — 新接口测试

*If none: "Existing infrastructure covers all phase requirements."*

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| RPC 调用兼容性 | 新接口与现有 transporter 兼容 | 需要真实网络调用 | 运行完整集成测试 |

*If none: "All phase behaviors have automated verification."*

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency < 60s
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** {pending / approved YYYY-MM-DD}
