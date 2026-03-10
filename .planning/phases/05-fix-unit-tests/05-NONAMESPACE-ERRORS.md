# 非命名空间错误文档

本文档记录 Plan 05-03 发现的非命名空间相关测试错误，供后续 Plan 05-05 处理。

## 摘要

| 模块 | 错误数 | 失败数 | 主要问题类型 |
|------|--------|--------|-------------|
| Serializer | 12 | 7 | 异常类型不匹配 |
| Reflection | 9 | 28 | 方法未定义 |
| DI | 6 | 1 | 类型不匹配 |
| Cache | 12 | 0 | Swoole 依赖缺失 |

## 详细错误分析

### 1. Cache 模块 (12 errors)

**错误类型:** `Error: Class "kuiper\swoole\Coroutine" not found`

**受影响文件:**
- `tests/cache/FileDriverTest.php`

**原因分析:**
- FileDriver 类尝试调用 `kuiper\swoole\Coroutine::create()` 方法
- 测试环境未安装 Swoole 扩展

**解决方案建议:**
1. 添加 Swoole 扩展检测，在非 Swoole 环境跳过相关测试
2. 或使用 Mock 对象替代 Swoole 协程功能

### 2. Reflection 模块 (9 errors)

**错误类型:** `Error: Call to undefined method kuiper\reflection\ReflectionNamespace::getClassMetadata()`

**受影响文件:**
- `tests/reflection/integration/ReflectionNamespaceTest.php`

**原因分析:**
- `ReflectionNamespace` 类不存在 `getClassMetadata()` 方法
- 可能是 API 变更但测试未更新

**解决方案建议:**
1. 检查 `ReflectionNamespace` 类的实际 API
2. 更新测试使用正确的方法名或删除已废弃的测试

### 3. DI 模块 (6 errors)

**错误类型:** `TypeError: kuiper\di\ComponentDefinitionSource::getNonInstantiableReason(): Argument #1 ($class) must be of type kuiper\reflection\ReflectionClassInterface, ReflectionClass given`

**受影响文件:**
- 可能在 `tests/di/ComponentScannerTest.php` 或相关文件

**原因分析:**
- 方法期望 `kuiper\reflection\ReflectionClassInterface` 类型
- 但传入了 PHP 原生 `ReflectionClass` 对象
- 类型系统不兼容

**解决方案建议:**
1. 使用 `kuiper\reflection\ReflectionClass` 替代原生 `ReflectionClass`
2. 或修改方法签名接受原生 ReflectionClass

### 4. Serializer 模块 (12 errors + 7 failures)

**错误类型 1:** `kuiper\serializer\exception\MalformedJsonException: No error, json string was 'false'`

**原因分析:**
- 代码尝试为 `json_decode('false')` 抛出 MalformedJsonException
- 但 `false` 是有效的 JSON 值

**解决方案建议:**
- 修复异常抛出逻辑，不要为有效 JSON 抛出异常

**错误类型 2:** `Failed asserting that exception of type "JsonException" matches expected exception "kuiper\serializer\exception\MalformedJsonException"`

**原因分析:**
- 代码抛出 `JsonException` 而非预期的 `MalformedJsonException`
- PHP 8+ json 函数默认抛出 `JsonException`

**解决方案建议:**
1. 捕获 `JsonException` 并包装为 `MalformedJsonException`
2. 或更新测试期望 `JsonException`

**错误类型 3:** `Failed asserting that exception of type "JsonException" matches expected exception "InvalidArgumentException"`

**原因分析:**
- 类型验证失败时抛出 `JsonException` 而非 `InvalidArgumentException`

**解决方案建议:**
- 在 JSON 解析之前进行类型验证，抛出正确的异常类型

## 优先级建议

1. **高优先级:** DI 模块类型错误 - 影响核心依赖注入功能
2. **中优先级:** Cache 模块 Swoole 依赖 - 添加条件跳过
3. **低优先级:** Serializer 模块异常类型 - 功能性问题但不影响核心流程
4. **低优先级:** Reflection 模块 API 变更 - 可能需要删除废弃测试

## 下一步行动

这些错误将在 Plan 05-05 中处理。建议按以下顺序：

1. DI 模块类型修复
2. Cache 模块 Swoole 条件跳过
3. Reflection 模块 API 更新
4. Serializer 模块异常处理

---
*文档生成时间: 2026-03-04*
*来源: Plan 05-03 执行结果*
