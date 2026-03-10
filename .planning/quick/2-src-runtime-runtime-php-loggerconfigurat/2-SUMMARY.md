# Quick Task 2 摘要

## 任务描述
重构 `ContainerBuilder` 和 `ComponentScanner`，引入 `ComponentScannerBuilder` 解决参数膨胀问题。

## 修改内容

### 1. 新文件: `src/di/ComponentScannerBuilder.php`
- 使用 Builder 模式管理 `ComponentScanner` 的复杂配置
- 提供流畅的 API：`addNamespace()`, `addNamespaces()`, `excludeNamespace()`, `withFileCache()`, `withLogger()`
- 将配置收集和对象创建分离

### 2. 修改文件: `src/di/ComponentScanner.php`
- 构造函数现在接收 `namespacesToScan` 和 `excludedNamespaces` 参数
- `scan()` 方法不再需要参数，使用构造函数传入的命名空间
- 移除了 `exclude()` 方法（现在通过构造函数传入）
- 实现了 `LoggerAwareInterface`

### 3. 修改文件: `src/di/ContainerBuilder.php`
- 移除了 `namespacesToScan`, `excludedNamespaces`, `componentScanCache`, `componentScanLogger` 属性
- 添加了 `?ComponentScannerBuilder $scannerBuilder` 属性
- 添加了 `getScannerBuilder()` 私有方法
- 修改了 `componentScan()`, `componentScanExclude()`, `setComponentScanCache()`, `setComponentScanLogger()` 方法，改为操作 builder
- 修改了 `scanComponents()` 方法，使用 builder 创建 scanner

### 4. 修改文件: `src/runtime/Runtime.php`
- 适配新的 ContainerBuilder API（保持不变，因为 API 兼容）

### 5. 修改测试: `tests/di/ComponentScannerTest.php`
- 更新 `testScan()` 测试，使用新的构造函数参数传递命名空间

## 优势
- **解决参数膨胀**: ComponentScanner 的 5 个参数由 builder 管理
- **更清晰的职责**: ContainerBuilder 不再直接管理 scanner 的依赖
- **更易扩展**: 未来添加 scanner 配置只需修改 builder
- **减少重复代码**: 无需在 ContainerBuilder 中重复 setter 方法
- **向后兼容**: ContainerBuilder 的公开 API 保持不变

## 验证结果
- ✅ PHP 语法检查通过
- ✅ PHPUnit DI 测试通过 (100 tests, 158 assertions)
