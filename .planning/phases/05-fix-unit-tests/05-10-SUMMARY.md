---
phase: "05"
plan: "05-10"
subsystem: testing
tags: [gap-closure, rpc-tests, mock-fix]
dependency_graph:
  requires: [05-08]
  provides: []
  affects: [rpc-transporter-tests]
tech-stack:
  added: []
  patterns: [phpunit-mocking, psr-7-streaminterface]
key-files:
  created: []
  modified:
    - path: tests/rpc/transporter/SwooleTcpTransporterTest.php
      purpose: "Fixed mock getBody() return type and method name"
decisions: []
metrics:
  duration: 300
  completed_date: "2026-03-04"
---

# Phase 05 Plan 05-10: Fix RPC Transporter Mock Return Type

## Summary

修复 `SwooleTcpTransporterTest` 中的 Mock 对象返回类型错误和方法名错误。将 `getBody()` 的返回值从 `string` 改为 `StreamInterface`，并将测试方法中的 `send()` 改为正确的 `createSession()` 方法名。

## Changes Made

### 1. Fixed Mock Return Type (testSendBeforeConnect)

**File:** `tests/rpc/transporter/SwooleTcpTransporterTest.php`

**Before:**
```php
$request = $this->createMock(\Psr\Http\Message\RequestInterface::class);
$request->method('getBody')->willReturn('test data');
```

**After:**
```php
$stream = $this->createMock(StreamInterface::class);
$stream->method('__toString')->willReturn('test data');

$request = $this->createMock(\Psr\Http\Message\RequestInterface::class);
$request->method('getBody')->willReturn($stream);
```

### 2. Fixed Mock Return Type (testConnectionErrorHandling)

**Before:**
```php
$request = $this->createMock(\Psr\Http\Message\RequestInterface::class);
$request->method('getBody')->willReturn('test');
```

**After:**
```php
$stream = $this->createMock(StreamInterface::class);
$stream->method('__toString')->willReturn('test');

$request = $this->createMock(\Psr\Http\Message\RequestInterface::class);
$request->method('getBody')->willReturn($stream);
```

### 3. Fixed Method Name

根据 PSR-7 标准，`getBody()` 必须返回 `StreamInterface` 而非 `string`。同时修复了方法名错误：

**Before:**
```php
$transporter->send($request);
```

**After:**
```php
$transporter->createSession($request);
```

### 4. Added Import

```php
use Psr\Http\Message\StreamInterface;
```

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 1 - Bug] Fixed incorrect method name in tests**
- **Found during:** Task 2 (verification)
- **Issue:** Tests called `send()` method which doesn't exist on `SwooleTcpTransporter`
- **Fix:** Changed to `createSession()` which is the correct method name from `AbstractTcpTransporter`
- **Files modified:** `tests/rpc/transporter/SwooleTcpTransporterTest.php`
- **Commit:** e22c9e9

## Verification Results

### Test Results

```bash
./vendor/bin/phpunit tests/rpc/transporter/SwooleTcpTransporterTest.php --no-coverage
```

**Result:** OK (21 tests, 36 assertions)

All tests pass:
- testConstructor
- testConstructorWithOptions
- testSetOptions
- testGetEndpoint
- testGetEndpointReturnsNullWhenNotSet
- testSetEndpointViaOptions
- testDefaultOptions
- testClientOptionsAreSet
- testSetOptionsUpdatesClientOptions
- testCreateSwooleClient
- testIsOpen
- testClose
- testSendBeforeConnect (fixed)
- testSetLogger
- testEndpointParsing
- testPackageMaxLengthOption
- testOpenLengthCheckOption
- testPackageLengthOffsetOption
- testConnectionErrorHandling (fixed)
- testDestructor
- testOptionsMerge

## Commits

| Commit | Message |
|--------|---------|
| e22c9e9 | fix(05-10): fix SwooleTcpTransporterTest mock return type and method name |

## Self-Check: PASSED

- [x] Modified file exists: `tests/rpc/transporter/SwooleTcpTransporterTest.php`
- [x] Commit exists: e22c9e9
- [x] All 21 tests pass
- [x] Mock return type corrected (StreamInterface instead of string)
- [x] Method name corrected (createSession instead of send)
