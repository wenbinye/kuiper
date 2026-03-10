# Quick Task 2: Runtime Logger for ComponentScanner

## Task Description
让 src/runtime/Runtime.php 支持通过预先创建一个饱和 LoggerConfiguration 的 ContainerBuilder 生成 LoggerInterface 对象，设置到后面的 ContainerBuilder 中，传递到 ComponentScanner 用于记录 component_scan 扫描日志。

## Files to Modify

### 1. src/di/ContainerBuilder.php
- 添加 `?LoggerInterface $componentScanLogger` 属性
- 添加 `setComponentScanLogger(?LoggerInterface $logger): self` 方法
- 修改 `scanComponents()` 方法，将 logger 传递给 ComponentScanner

### 2. src/runtime/Runtime.php
- 添加 `kuiper\logger\LoggerConfiguration` 的 use 语句
- 修改 `createContainer()` 方法：
  - 先创建临时 ContainerBuilder，只添加 LoggerConfiguration
  - 构建临时容器并获取 LoggerInterface
  - 将这个 logger 传递给主 ContainerBuilder 的 setComponentScanLogger()

## Implementation Steps

### Step 1: ContainerBuilder 添加 Logger 支持
修改 `src/di/ContainerBuilder.php`：
1. 添加 `use Psr\Log\LoggerInterface;`
2. 添加属性 `private ?LoggerInterface $componentScanLogger = null;`
3. 添加方法 `setComponentScanLogger(?LoggerInterface $logger): self`
4. 在 `scanComponents()` 中传递 logger 给 ComponentScanner

### Step 2: Runtime 预创建 Logger
修改 `src/runtime/Runtime.php`：
1. 添加 `use kuiper\logger\LoggerConfiguration;`
2. 在 `createContainer()` 中：
   - 创建临时 ContainerBuilder（$loggerBuilder）
   - 添加 LoggerConfiguration
   - 构建临时容器，获取 LoggerInterface
   - 将 logger 传递给主 ContainerBuilder

## Verification
- PHP 语法检查
- PHPUnit 测试通过
- 代码风格检查
