<?php

declare(strict_types=1);

namespace examples\serializer;

use kuiper\serializer\Serializer;

/**
 * 优先级枚举 (无值枚举)
 */
enum Priority
{
    case LOW;
    case MEDIUM;
    case HIGH;
    case CRITICAL;
}

/**
 * 任务状态枚举 (有值枚举)
 */
enum TaskStatus: string
{
    case TODO = 'todo';
    case IN_PROGRESS = 'in_progress';
    case REVIEW = 'review';
    case DONE = 'done';
}

/**
 * 任务
 */
class Task
{
    public function __construct(
        public readonly string $title,
        public readonly Priority $priority,
        public readonly TaskStatus $status,
        public readonly ?\DateTimeImmutable $dueDate = null
    ) {
    }
}

/**
 * 枚举类型示例
 */
class EnumExample
{
    public static function run(): void
    {
        $serializer = new Serializer();

        // 创建任务
        $task = new Task(
            title: 'Implement serializer documentation',
            priority: Priority::HIGH,
            status: TaskStatus::IN_PROGRESS,
            dueDate: new \DateTimeImmutable('2024-03-01')
        );

        // 序列化任务
        $json = $serializer->toJson($task, JSON_PRETTY_PRINT);
        echo "任务序列化结果:\n";
        echo $json . "\n";

        // 反序列化任务
        $restoredTask = $serializer->fromJson($json, Task::class);
        echo "\n反序列化后的任务:\n";
        echo "Title: {$restoredTask->title}\n";
        echo "Priority: " . $restoredTask->priority->name . "\n";
        echo "Status: {$restoredTask->status->value}\n";
        echo "Due Date: {$restoredTask->dueDate?->format('Y-m-d')}\n";

        // 使用枚举名称反序列化 (UnitEnum)
        $json1 = '{"title":"Fix bug","priority":"CRITICAL","status":"todo"}';
        $task1 = $serializer->fromJson($json1, Task::class);
        echo "\n通过名称反序列化:\n";
        echo "Priority: {$task1->priority->name}, Status: {$task1->status->value}\n";

        // 使用枚举值反序列化 (BackedEnum)
        $json2 = '{"title":"Code review","priority":"MEDIUM","status":"review"}';
        $task2 = $serializer->fromJson($json2, Task::class);
        echo "\n通过值反序列化:\n";
        echo "Priority: {$task2->priority->name}, Status: {$task2->status->value}\n";

        // 序列化多个任务
        $tasks = [
            new Task('Task 1', Priority::LOW, TaskStatus::TODO),
            new Task('Task 2', Priority::MEDIUM, TaskStatus::IN_PROGRESS),
            new Task('Task 3', Priority::HIGH, TaskStatus::DONE),
        ];

        $tasksJson = $serializer->toJson($tasks);
        echo "\n多个任务序列化:\n";
        echo $tasksJson . "\n";
    }
}

// 如果直接运行此文件
if (php_sapi_name() === 'cli' && realpath($argv[0] ?? '') === __FILE__) {
    require_once __DIR__ . '/../../vendor/autoload.php';
    EnumExample::run();
}
