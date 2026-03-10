# Quick Task 3: ComponentScanner 移除全局 ComponentCollection 依赖

## 目标
修改 ComponentScanner 不使用全局变量 ComponentCollection，改为通过构造函数传入，实现更好的依赖注入和测试性。

## 文件修改

### 1. src/di/ComponentCollection.php
- 保持现有功能，作为可实例化的对象

### 2. src/di/ComponentScanner.php
**修改点：**
- 构造函数添加 `ComponentCollection $componentCollection` 参数
- 移除对全局 `ComponentCollection::register()` 的静态调用
- 使用实例方法 `$this->componentCollection->register()`

### 3. src/di/ComponentDefinitionSource.php
**修改点：**
- 构造函数添加 `ComponentCollection $componentCollection` 参数
- 使用传入的实例替代全局 `ComponentCollection::getInstance()`

### 4. src/di/ComponentScannerBuilder.php
**修改点：**
- 添加 `componentCollection` 属性
- 添加 `withComponentCollection()` 方法
- `build()` 方法将 ComponentCollection 传递给 ComponentScanner

### 5. src/di/ContainerBuilder.php
**修改点：**
- 创建 `ComponentCollection` 实例
- 通过 builder 设置到 ComponentScanner
- 在 `build()` 方法中将 ComponentCollection 注册到 Container
- ComponentDefinitionSource 也使用同一个 ComponentCollection 实例

## 验证
1. PHP 语法检查
2. PHPUnit 测试通过
3. 确保组件扫描和依赖注入正常工作
