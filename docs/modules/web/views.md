# 视图集成

Kuiper Web 模块支持多种模板引擎，包括 PHP 原生模板和 Twig 模板引擎。视图系统将数据与模板分离，使页面维护更加简单。

## 视图概述

### 视图接口

所有视图实现都遵循 `ViewInterface` 接口：

```php
<?php
namespace kuiper\web\view;

interface ViewInterface
{
    /**
     * 渲染视图
     *
     * @param string $name 视图名称
     * @param array $context 模板变量
     * @return string 渲染后的内容
     */
    public function render(string $name, array $context = []): string;
}
```

### ViewAwareTrait

控制器可以使用 `ViewAwareTrait` 来简化视图操作：

```php
<?php
use kuiper\web\view\ViewAwareTrait;

#[Controller]
class BaseController
{
    use ViewAwareTrait;

    protected function render(string $template, array $data = []): string
    {
        return $this->view->render($template, $data);
    }
}
```

## PhpView

### 基本使用

PhpView 使用 PHP 作为模板引擎：

```php
<?php
declare(strict_types=1);

namespace App\controller;

use kuiper\web\attribute\Controller;
use kuiper\web\attribute\GetMapping;
use kuiper\web\view\PhpView;
use kuiper\web\view\ViewAwareTrait;
use kuiper\di\attribute\Component;

#[Controller]
#[Component]
class HomeController
{
    use ViewAwareTrait;

    public function __construct()
    {
        // 创建 PhpView 实例
        $this->view = new PhpView(
            __DIR__ . '/../../views',  // 模板目录
            '.php',                     // 文件扩展名
            false,                      // 自动转义
            true                        // 包含辅助函数
        );
    }

    #[GetMapping("/")]
    public function index(): string
    {
        return $this->view->render('home', [
            'title' => 'Welcome',
            'users' => ['Alice', 'Bob', 'Charlie'],
        ]);
    }
}
```

### 模板文件

创建视图模板 `views/home.php`：

```php
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title><?= $this->e($title) ?></title>
</head>
<body>
    <h1><?= $this->e($title) ?></h1>

    <ul>
        <?php foreach ($users as $user): ?>
            <li><?= $this->e($user) ?></li>
        <?php endforeach; ?>
    </ul>

    <?php if ($this->helpers->hasFlash('success')): ?>
        <div class="alert alert-success">
            <?= $this->e($this->helpers->getFlash('success')) ?>
        </div>
    <?php endif; ?>
</body>
</html>
```

::: tip 模板变量
模板中可以直接访问传递的变量，如 `$title` 和 `$users`。
`$this->e()` 是转义函数，`$this->helpers` 是辅助对象。
:::

### 自动转义

启用自动转义以提高安全性：

```php
<?php
$this->view = new PhpView(
    __DIR__ . '/../../views',
    '.php',
    true,  // 启用自动转义
    true
);
```

启用自动转义后，所有标量值都会被自动转义：

```php
// 模板中的变量会被自动转义
<?= $userInput ?>  <!-- 自动转义 -->
```

### 视图辅助函数

PhpView 提供了 `ViewHelpers` 辅助类：

```php
<?php
// 在模板中使用

// URL 生成
<?= $this->helpers->urlFor('user.show', ['id' => $user['id']]) ?>

// Flash 消息
<?= $this->helpers->getFlash('success') ?>

// 请求信息
<?= $this->helpers->oldInput('username') ?>

// 条件输出
<?= $this->helpers->e($value) ?? 'default' ?>

// CSRF Token
<input type="hidden" name="csrf_token" value="<?= $this->helpers->csrfToken() ?>">
```

### 完整的 PHP 模板示例

```php
<?php /* views/users/list.php */ ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title><?= $this->e($title) ?> - 用户列表</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <div class="container">
        <h1><?= $this->e($title) ?></h1>

        <?php if ($this->helpers->hasFlash('success')): ?>
            <div class="alert alert-success">
                <?= $this->e($this->helpers->getFlash('success')) ?>
            </div>
        <?php endif; ?>

        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>姓名</th>
                    <th>邮箱</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= $this->e($user['id']) ?></td>
                        <td><?= $this->e($user['name']) ?></td>
                        <td><?= $this->e($user['email']) ?></td>
                        <td>
                            <a href="<?= $this->helpers->urlFor('user.show', ['id' => $user['id']]) ?>">
                                查看
                            </a>
                            <a href="<?= $this->helpers->urlFor('user.edit', ['id' => $user['id']]) ?>">
                                编辑
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($totalPages > 1): ?>
            <nav aria-label="分页导航">
                <ul class="pagination">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="<?= $i === $currentPage ? 'active' : '' ?>">
                            <a href="<?= $this->helpers->urlFor('user.list', ['page' => $i]) ?>">
                                <?= $i ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</body>
</html>
```

## TwigView

### 配置 Twig

首先安装 Twig：

```bash
composer require twig/twig
```

### 基本使用

```php
<?php
declare(strict_types=1);

namespace App\controller;

use kuiper\web\attribute\Controller;
use kuiper\web\attribute\GetMapping;
use kuiper\web\view\TwigView;
use kuiper\web\view\ViewAwareTrait;
use kuiper\di\attribute\Component;

#[Controller]
#[Component]
class TwigController
{
    use ViewAwareTrait;

    public function __construct()
    {
        // 创建 Twig 环境配置
        $loader = new \Twig\Loader\FilesystemLoader(__DIR__ . '/../../views');
        $twig = new \Twig\Environment($loader, [
            'cache' => __DIR__ . '/../../cache/twig',
            'debug' => true,
        ]);

        // 创建 TwigView
        $this->view = new TwigView($twig, '.html');
    }

    #[GetMapping("/twig")]
    public function index(): string
    {
        return $this->view->render('home', [
            'title' => 'Welcome',
            'users' => ['Alice', 'Bob', 'Charlie'],
        ]);
    }
}
```

### Twig 模板

创建 Twig 模板 `views/home.html`：

```twig
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>{{ title }}</title>
</head>
<body>
    <h1>{{ title }}</h1>

    <ul>
        {% for user in users %}
            <li>{{ user }}</li>
        {% endfor %}
    </ul>

    {% if flash('success') %}
        <div class="alert alert-success">
            {{ flash('success') }}
        </div>
    {% endif %}
</body>
</html>
```

### Twig 扩展

添加自定义 Twig 扩展：

```php
<?php
declare(strict_types=1);

namespace App\twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class AppExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('url', [$this, 'urlGenerator']),
            new TwigFunction('old', [$this, 'oldInput']),
        ];
    }

    public function urlGenerator(string $name, array $params = []): string
    {
        // 生成 URL
        return "/{$name}?" . http_build_query($params);
    }

    public function oldInput(string $key, $default = ''): string
    {
        // 获取旧输入
        return $_SESSION['old'][$key] ?? $default;
    }
}
```

注册扩展：

```php
<?php
$twig = new \Twig\Environment($loader);
$twig->addExtension(new \App\twig\AppExtension());
```

### 完整的 Twig 模板示例

```twig
{# views/users/list.html #}
{% extends "layout.html" %}

{% block title %}用户列表 - {{ parent() }}{% endblock %}

{% block content %}
    <div class="container">
        <h1>用户列表</h1>

        {% if flash('success') %}
            <div class="alert alert-success">
                {{ flash('success') }}
            </div>
        {% endif %}

        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>姓名</th>
                    <th>邮箱</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                {% for user in users %}
                    <tr>
                        <td>{{ user.id }}</td>
                        <td>{{ user.name }}</td>
                        <td>{{ user.email }}</td>
                        <td>
                            <a href="{{ url('user.show', {id: user.id}) }}">查看</a>
                            <a href="{{ url('user.edit', {id: user.id}) }}">编辑</a>
                        </td>
                    </tr>
                {% endfor %}
            </tbody>
        </table>

        {% if totalPages > 1 %}
            <nav aria-label="分页导航">
                <ul class="pagination">
                    {% for i in 1..totalPages %}
                        <li class="{{ i == currentPage ? 'active' : '' }}">
                            <a href="{{ url('user.list', {page: i}) }}">
                                {{ i }}
                            </a>
                        </li>
                    {% endfor %}
                </ul>
            </nav>
        {% endif %}
    </div>
{% endblock %}
```

### 模板继承

创建基础模板 `views/layout.html`：

```twig
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{% block title %}My App{% endblock %}</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    {% block head %}{% endblock %}
</head>
<body>
    <nav class="navbar">
        <a href="{{ url('home') }}">首页</a>
        <a href="{{ url('user.list') }}">用户</a>
    </nav>

    <main>
        {% block content %}{% endblock %}
    </main>

    <footer>
        {% block footer %}&copy; 2024 My App{% endblock %}
    </footer>

    <script src="/assets/js/app.js"></script>
    {% block scripts %}{% endblock %}
</body>
</html>
```

子模板继承基础模板：

```twig
{% extends "layout.html" %}

{% block title %}用户列表 - {{ parent() }}{% endblock %}

{% block content %}
    <h1>用户列表</h1>
    <!-- 页面内容 -->
{% endblock %}
```

## 在控制器中使用视图

### 创建视图服务

在配置类中定义视图服务：

```php
<?php
declare(strict_types=1);

namespace App\attributes;

use kuiper\di\attribute\Configuration;
use kuiper\di\attribute\Bean;
use kuiper\web\view\ViewInterface;
use kuiper\web\view\TwigView;
use kuiper\web\view\PhpView;

#[Configuration]
class ViewConfiguration
{
    #[Bean('phpView')]
    public function phpView(): ViewInterface
    {
        return new PhpView(
            __DIR__ . '/../../views',
            '.php',
            false,
            true
        );
    }

    #[Bean('twigView')]
    public function twigView(): ViewInterface
    {
        $loader = new \Twig\Loader\FilesystemLoader(__DIR__ . '/../../views');
        $twig = new \Twig\Environment($loader, [
            'cache' => __DIR__ . '/../../cache/twig',
            'debug' => env('APP_DEBUG', false),
        ]);

        return new TwigView($twig, '.html');
    }
}
```

### 在控制器中注入视图

```php
<?php
declare(strict_types=1);

namespace App\controller;

use kuiper\web\view\ViewInterface;
use kuiper\web\attribute\Controller;
use kuiper\web\attribute\GetMapping;
use kuiper\di\attribute\Component;

#[Controller]
#[Component]
class UserController
{
    public function __construct(
        private ViewInterface $view
    ) {}

    #[GetMapping("/users")]
    public function index(): string
    {
        $users = $this->userService->getAll();

        return $this->view->render('users/list', [
            'title' => '用户列表',
            'users' => $users,
            'currentPage' => 1,
            'totalPages' => 5,
        ]);
    }

    #[GetMapping("/users/{id}")]
    public function show(int $id): string
    {
        $user = this->userService->find($id);

        if (!$user) {
            return $this->view->render('errors/404', [
                'title' => '未找到',
            ]);
        }

        return $this->view->render('users/show', [
            'title' => $user['name'],
            'user' => $user,
        ]);
    }
}
```

## 视图最佳实践

### 1. 分离业务逻辑和视图

```php
<?php
// ✅ 好的做法：控制器准备数据，视图只负责渲染
#[GetMapping("/users")]
public function index(): string
{
    $users = $this->userService->getAll();  // 业务逻辑

    return $this->view->render('users/list', [
        'users' => $users,  // 只传递数据
    ]);
}

// ❌ 不好的做法：在模板中进行业务逻辑
{# 在模板中查询数据库 #}
{% for user in userService.getAll() %}
    {{ user.name }}
{% endfor %}
```

### 2. 使用模板继承

```twig
{# ✅ 好的做法：使用基础模板 #}
{% extends "layout.html" %}
{% block content %}{% endblock %}

{# ❌ 不好的做法：每个模板都重复 HTML 结构 #}
<!DOCTYPE html>
<html>
<head>...</head>
<body>...</body>
</html>
```

### 3. 始终转义输出

```php
// ✅ 好的做法：自动转义或手动转义
<?= $this->e($userInput) ?>
{{ userInput | e }}

// ❌ 不好的做法：不转义用户输入
<?= $userInput ?>
{{ userInput }}
```

### 4. 使用视图组件

```php
<?php
// 创建可重用的视图组件
class UserCardComponent
{
    public function render(array $user): string
    {
        return $this->view->render('components/user-card', [
            'user' => $user,
        ]);
    }
}

// 在控制器中使用
#[GetMapping("/users")]
public function index(): string
{
    $users = $this->userService->getAll();
    $cards = array_map([$this->userCard, 'render'], $users);

    return $this->view->render('users/index', [
        'userCards' => implode("\n", $cards),
    ]);
}
```

## 下一步

- [ ] 学习[错误处理](error-handling.md)以处理异常
- [ ] 查看[测试](testing.md)以编写测试用例
- [ ] 了解[请求响应](request-response.md)以处理 HTTP 消息
