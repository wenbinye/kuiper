# 编码规范

**分析日期:** 2026-03-03

## 命名模式

**文件:**
- 类: PascalCase（如 `ContainerBuilder.php`、`SwooleTableCache.php`）
- 测试文件: `*Test.php` 后缀（如 `ConfigurationTest.php`、`FileDriverTest.php`）
- Fixtures: `fixtures/` 目录，使用有意义的名称
- 配置: 项目根目录的 `config.php` 和 `container.php`

**函数/方法:**
- 公共方法: camelCase（如 `testSetAndGet()`、`createBuilder()`）
- 保护/私有方法: camelCase（如 `initialize()`、`setUp()`、`tearDown()`）
- 工具函数: camelCase（如 `storeData()`、`getData()`）
- 测试方法: `test*` 前缀或描述性 camelCase

**变量:**
- 局部变量: camelCase（如 `$classLoader`、`$container`、`$cacheDir`）
- 实例属性: 带可见性修饰符的 camelCase（如 `protected ?ServerRequestInterface $request = null;`）
- 常量: UPPER_SNAKE_CASE（如 `TTL`、`MAX_SIZE`）
- 静态属性: camelCase（如 `$configurations`）

**类型:**
- 接口: PascalCase 带有 `Interface` 后缀（如 `ControllerInterface`、`ContainerInterface`）
- 异常: PascalCase 带有 `Exception` 后缀（如 `ReflectionException`、`InvalidAttribute`）
- 属性: PascalCase（如 `Controller`、`Component`、`Configuration`）
- 枚举: PascalCase（如 `Status`）

## 代码风格

**格式化:**
- 工具: PHP CS Fixer
- 标准: Symfony 编码标准（`@Symfony`）
- 强制执行的关键规则:
  - 所有文件中包含 `declare(strict_types=1)`
  - 短数组语法: `[]` 而非 `array()`
  - 单行字符串: 优先使用单引号
  - 多行字符串: 双引号
  - 多行数组/参数中的尾随逗号
  - 不使用 Yoda 条件

**文件组织:**
- 包含版权声明和许可证的文件头
- 在 `<?php` 之后的第一行声明严格类型
- 命名空间声明
- 按字母顺序排序的 use 语句
- 命名空间后的空行
- 带有 PHPDoc 块的类声明
- 类开始大括号后的空行
- 方法之间用空行分隔
- 语句的 1 级缩进（4 个空格）

**PHPDoc 标准:**
- 始终包含以下内容的 PHPDoc:
  - 公共方法
  - 不明显的类属性
  - 常量
  - 复杂逻辑块
- 格式:
  ```php
  /**
   * 描述方法的功能。
   *
   * @param Type $param 描述
   * @return Type 描述
   */
  ```
- 使用 `@psalm-*` 注解表示 Psalm 特定类型
- 包含异常的 `@throws` 注解
- 使用 `@deprecated` 表示已弃用的方法

## 导入组织

**顺序:**
1. 外部 vendor 导入（不在 `kuiper\` 命名空间中）
2. 框架导入（`kuiper\*`）
3. 本地应用导入（`App\*` 或 `Demo\*`）
4. 相对导入（尽可能避免）

**路径别名:**
- 未配置自定义别名
- 仅使用绝对导入
- PSR-4 自动加载，`kuiper\` → `src/`

**规则:**
- 按命名空间分组导入
- 组内按字母顺序排序
- 无未使用的导入（由 `no_unused_imports` 强制）
- 移除别名导入（框架禁用 `no_alias_functions`）

## 错误处理

**模式:**
- 自定义异常层次:
  - `kuiper\exception\Exception`（基类）
  - `kuiper\di\exception\InvalidAttribute`
  - `kuiper\serializer\exception\SerializeException`
- 对预期失败使用 try-catch 块
- 需要时使用上下文重新抛出异常
- 保留先前异常的异常链
- 永远不要静默忽略异常（特定 teardown 场景除外）

**异常测试:**
- 在测试中使用 `expectException()` 和 `expectExceptionMessage()`
- 测试成功和失败场景
- 验证错误消息对用户友好

**输入验证:**
- 在系统边界验证:
  - 来自 HTTP 请求的用户输入
  - API 参数
  - 配置值
  - 文件操作
- 使用描述性消息快速失败
- 对无效参数使用 `InvalidArgumentException`

## 注释

**何时注释:**
- 复杂的业务逻辑
- 性能关键代码
- 带有开发者名称/日期的 TODO 项目
- 框架限制的变通方法
- 复杂的数据库查询
- 安全敏感操作

**JSDoc/TSDoc:**
- 所有公共 API 必须包含
- 包含参数、返回类型、异常
- 使用清晰、简洁的描述
- 复杂时提供示例:
  ```php
  /**
   * 使用指定配置创建新容器构建器。
   *
   * @param ClassLoader $classLoader 自动加载器实例
   * @param ConfigInterface $config 应用配置
   * @return ContainerBuilder 容器构建器实例
   * @throws ConfigurationException 如果配置无效
   *
   * @example
   * $builder = ContainerBuilder::create($loader, $config);
   * $builder->addConfiguration(new AppConfiguration());
   */
  ```

## 函数设计

**大小:**
- 方法通常少于 50 行
- 将复杂逻辑提取到辅助方法
- 每个方法最多 100 行
- 每个方法的单一职责

**参数:**
- 理想情况 3-5 个参数
- 对 >3 个参数使用参数对象
- 可选参数放在最后
- 为所有参数使用类型提示

**返回值:**
- 每个方法单一返回类型
- 使用 `null` 表示缺失，而非 false（除非是布尔值）
- 优先使用不可变返回值
- 始终在签名中指定返回类型

## 模块设计

**导出:**
- 类是主要的"导出"机制
- 使用接口表示契约
- 除框架辅助函数外无全局函数
- 私有方法作为实现细节

**桶文件:**
- 此代码库中未使用
- 每个类单独导入

**依赖注入:**
- 使用 `#[Component]` 属性标记服务
- 使用 `#[Bean]` 属性标记配置方法
- 优先使用构造函数注入
- 接口注入以提高可测试性

---

*规范分析: 2026-03-03*
