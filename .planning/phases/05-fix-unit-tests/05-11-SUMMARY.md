---
phase: "05"
plan: "05-11"
subsystem: testing
tags: [gap-closure, web-tests, logger-injection]
dependency_graph:
  requires: [05-08]
  provides: []
  affects: [web-tests]
tech-stack:
  added: []
  patterns: [PSR-3 Logger, Prophecy mocking]
key-files:
  created: []
  modified:
    - path: tests/web/middleware/AccessLogTest.php
      purpose: "Test with proper Logger mock injection"
decisions: []
metrics:
  duration_seconds: 120
  completed_at: "2026-03-04T15:35:00Z"
  tasks_completed: 1
  files_modified: 1
---

# Phase 05 Plan 05-11: Fix Web Tests Logger Injection

## Summary

Fixed AccessLogTest Logger injection issue. The test was failing with "Call to member function info() on null" because the Logger mock was created but not injected into the AccessLog middleware.

## Changes Made

### tests/web/middleware/AccessLogTest.php

**Fixed testProcessWithDefaultSampleRate:**
- Added `$middleware->setLogger($logger->reveal())` after creating the middleware

**Fixed testProcessWithValidSampleRate:**
- Added `$middleware->setLogger($logger->reveal())` after creating the middleware
- Added formatter mock configuration: `$formatter->format()->willReturn(['message'])`
- Added logger expectation: `$logger->info('message')`

## Test Results

```
PHPUnit 11.5.42 by Sebastian Bergmann and contributors.

.......                                                             7 / 7 (100%)

Time: 00:00.018, Memory: 14.00 MB

OK (7 tests, 15 assertions)
```

All 7 tests pass.

## Root Cause

The `AccessLog` middleware implements `LoggerAwareInterface` and uses `LoggerAwareTrait`, which provides a `setLogger()` method. However, the `$logger` property is not initialized by default. When tests called `$middleware->process()` without first setting the logger via `setLogger()`, the code would fail when trying to call `$this->logger->info()`.

## Deviations from Plan

None - plan executed exactly as written.

## Commits

- `205cbbb`: fix(05-11): fix AccessLogTest Logger injection

## Self-Check: PASSED

- [x] AccessLogTest passes
- [x] No "Call to member function info() on null" errors
- [x] All 7 tests pass with 15 assertions
