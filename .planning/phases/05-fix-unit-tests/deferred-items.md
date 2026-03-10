# Deferred Items from Plan 05-04

## Pre-existing Issues (Out of Scope)

These issues were discovered during plan 05-04 execution but are not related to the task of adding Swoole skip logic. They should be addressed in a future plan.

### 1. LockTest Fatal Error
- **File**: `tests/swoole/concurrency/LockTest.php`
- **Error**: `Call to undefined method Swoole\Lock::trylock()`
- **Source**: `src/swoole/concurrency/SwooleLock.php:41`
- **Cause**: Swoole version incompatibility - `trylock()` method not available in installed Swoole version

### 2. Missing ClientSettings Class
- **File**: `tests/rpc/transporter/SwooleTcpTransporterTest.php`
- **File**: `tests/rpc/transporter/SwooleCoroutineTcpTransporterTest.php`
- **Error**: `Class "kuiper\swoole\constants\ClientSettings" not found`
- **Source**: `src/rpc/transporter/SwooleTcpTransporter.php:32`
- **Cause**: Missing source file or class import issue

### 3. Invalid Service Endpoint Format
- **File**: `tests/rpc/servicediscovery/SwooleTableServiceEndpointCacheTest.php`
- **Error**: `InvalidArgumentException: invalid service endpoint 'tcp://localhost:8080'`
- **Source**: `src/rpc/servicediscovery/ServiceEndpoint.php:41`
- **Cause**: ServiceEndpoint::fromString() does not accept 'tcp://' format

## Summary

All 6 test files targeted by Plan 05-04 now have proper Swoole skip logic:
1. `tests/cache/SwooleTableCacheTest.php` - Added annotation + runtime check
2. `tests/swoole/CoroutineTest.php` - Added annotation + runtime check
3. `tests/swoole/SwooleHelperTest.php` - Added annotation + runtime check
4. `tests/rpc/transporter/SwooleTcpTransporterTest.php` - Added runtime check
5. `tests/rpc/transporter/SwooleCoroutineTcpTransporterTest.php` - Added runtime check
6. `tests/rpc/servicediscovery/SwooleTableServiceEndpointCacheTest.php` - Added runtime check

The pre-existing errors above should be documented in 05-NONAMESPACE-ERRORS.md and addressed in a future plan.
