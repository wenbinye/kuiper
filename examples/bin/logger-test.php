#!/usr/bin/env php
<?php

declare(strict_types=1);

use Composer\Autoload\ClassLoader;
use kuiper\di\ContainerBuilder;
use kuiper\helper\Config;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use kuiper\logger\LoggerFactoryInterface;

$classLoader = require_once dirname(__DIR__).'/vendor/autoload.php';

// 创建容器
$container = createContainer($classLoader);

// 运行测试
runLoggerTests($container);

/**
 * 创建应用容器
 */
function createContainer(ClassLoader $classLoader): ContainerInterface
{
    $config = Config::create([
        'application' => [
            'name' => 'logger-test',
            'logging' => [
                'path' => dirname(__DIR__).'/logs',
                'loggers' => [
                    'root' => [
                        'console' => true,
                        'level' => 'debug',
                        'log_file' => 'default.log',
                        'error_log_file' => 'error.log',
                    ],
                ],
            ],
        ],
    ]);

    $builder = new ContainerBuilder($classLoader, $config);
    $builder->addConfiguration(new \kuiper\logger\LoggerConfiguration());

    return $builder->build();
}

/**
 * 运行日志测试
 */
function runLoggerTests(ContainerInterface $container): void
{
    echo "======================================\n";
    echo "   Kuiper Logger 模块测试脚本\n";
    echo "======================================\n\n";

    // 测试 1: 通过容器获取 Logger
    testGetLoggerFromContainer($container);

    // 测试 2: 测试各种日志级别
    testLogLevels($container);

    // 测试 3: 测试上下文信息
    testLogContext($container);

    // 测试 4: 测试自动注入
    testLoggerAwareInjection($container);

    // 测试 5: 通过 LoggerFactory 创建命名 Logger
    testLoggerFactory($container);

    echo "\n======================================\n";
    echo "✅ 所有测试完成！\n";
    echo "日志文件已写入 logs/ 目录：\n";
    echo "  - default.log (所有级别日志)\n";
    echo "  - error.log (仅错误级别日志)\n";
    echo "======================================\n";
}

/**
 * 测试通过容器获取 Logger
 */
function testGetLoggerFromContainer(ContainerInterface $container): void
{
    echo "【测试 1】通过容器获取 Logger\n";
    echo str_repeat('-', 40)."\n";

    $logger = $container->get(LoggerInterface::class);
    $logger->info('✓ 成功通过容器获取 Logger 实例');

    echo "\n";
}

/**
 * 测试各种日志级别
 */
function testLogLevels(ContainerInterface $container): void
{
    echo "【测试 2】测试各种日志级别\n";
    echo str_repeat('-', 40)."\n";

    $logger = $container->get(LoggerInterface::class);

    $logger->debug('🐛 调试信息 - 用于开发调试');
    $logger->info('ℹ️  普通信息 - 一般信息提示');
    $logger->notice('📢 注意 - 需要注意的事件');
    $logger->warning('⚠️  警告 - 警告信息');
    $logger->error('❌ 错误 - 错误信息');
    $logger->critical('🔥 严重错误 - 严重错误');
    $logger->alert('🚨 警报 - 需要立即采取行动');
    $logger->emergency('🆘 紧急 - 系统紧急');

    echo "\n";
}

/**
 * 测试上下文信息
 */
function testLogContext(ContainerInterface $container): void
{
    echo "【测试 3】测试上下文信息\n";
    echo str_repeat('-', 40)."\n";

    $logger = $container->get(LoggerInterface::class);

    // 用户登录场景
    $logger->info('用户登录成功', [
        'user_id' => 12345,
        'username' => 'test_user',
        'ip' => '192.168.1.100',
        'user_agent' => 'Mozilla/5.0',
    ]);

    // 数据库操作场景
    $logger->info('执行数据库查询', [
        'sql' => 'SELECT * FROM users WHERE id = ?',
        'params' => [12345],
        'execution_time' => '12ms',
    ]);

    // API 调用场景
    $logger->info('调用外部 API', [
        'url' => 'https://api.example.com/users/12345',
        'method' => 'GET',
        'status_code' => 200,
        'response_time' => '156ms',
    ]);

    // 错误场景
    $logger->error('数据库连接失败', [
        'host' => 'localhost',
        'port' => 3306,
        'database' => 'mydb',
        'error_code' => 'CONNECTION_REFUSED',
        'error_message' => 'Connection refused',
    ]);

    echo "\n";
}

/**
 * 测试自动注入
 */
function testLoggerAwareInjection(ContainerInterface $container): void
{
    echo "【测试 4】测试 LoggerAwareInterface 自动注入\n";
    echo str_repeat('-', 40)."\n";

    // 创建测试服务
    $testService = new class implements LoggerAwareInterface {
        use LoggerAwareTrait;

        public function doSomething(): void
        {
            $this->logger->info('✓ Service 方法执行 - Logger 已自动注入', [
                'service' => get_class($this),
                'method' => 'doSomething',
            ]);
        }
    };

    // 从容器获取服务，Logger 应该自动注入
    $container->injectOn($testService);
    $testService->doSomething();

    echo "\n";
}

/**
 * 测试 LoggerFactory
 */
function testLoggerFactory(ContainerInterface $container): void
{
    echo "【测试 5】测试 LoggerFactory 创建命名 Logger\n";
    echo str_repeat('-', 40)."\n";

    $factory = $container->get(LoggerFactoryInterface::class);

    // 创建不同命名的 Logger
    $userServiceLogger = $factory->create('App\\Service\\UserService');
    $userServiceLogger->info('✓ UserService Logger - 用户服务日志', [
        'service' => 'UserService',
        'action' => 'createUser',
    ]);

    $orderServiceLogger = $factory->create('App\\Service\\OrderService');
    $orderServiceLogger->info('✓ OrderService Logger - 订单服务日志', [
        'service' => 'OrderService',
        'action' => 'createOrder',
    ]);

    $paymentControllerLogger = $factory->create('App\\Controller\\PaymentController');
    $paymentControllerLogger->info('✓ PaymentController Logger - 支付控制器日志', [
        'controller' => 'PaymentController',
        'action' => 'processPayment',
    ]);

    echo "\n";
}
