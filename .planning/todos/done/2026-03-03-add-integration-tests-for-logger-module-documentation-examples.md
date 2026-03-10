---
created: 2026-03-03T23:04:52.518Z
title: Add integration tests for logger module documentation examples
area: docs
files:
  - docs/modules/logger/index.md
---

## Problem

The logger module documentation (`docs/modules/logger/index.md`) contains code examples that demonstrate framework features like:

1. Basic LoggerInterface injection in service classes
2. LoggerAwareInterface implementation
3. PSR-3 log levels usage
4. Named logger configuration via LoggerFactory

However, these code examples are not verified by automated tests. If the API changes or examples contain bugs, documentation will become outdated without detection.

## Solution

Create integration tests that verify all code examples in the documentation work correctly:

1. Create test file `tests/integration/logger/DocumentationExampleTest.php`
2. Test each code example from the documentation:
   - UserService with constructor injection
   - UserRepository with LoggerAwareInterface
   - All 8 PSR-3 log levels (debug, info, notice, warning, error, critical, alert, emergency)
   - Named loggers configuration example
3. Ensure tests fail if documentation examples become invalid

Reference: The existing `demo/bin/logger-test.php` already demonstrates some patterns that can be adapted.
