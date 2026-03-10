<?php

declare(strict_types=1);

namespace examples\serializer;

use kuiper\serializer\Serializer;

/**
 * 事件
 */
class Event
{
    public function __construct(
        public readonly string $name,
        public readonly \DateTimeImmutable $startTime,
        public readonly ?\DateTime $endTime = null,
        public readonly \DateTimeInterface $createdAt = new \DateTimeImmutable()
    ) {
    }
}

/**
 * 会议
 */
class Meeting
{
    public function __construct(
        public readonly string $title,
        public readonly \DateTimeInterface $scheduledAt,
        public readonly \DateTimeZone $timezone
    ) {
    }
}

/**
 * DateTime 处理示例
 */
class DateTimeExample
{
    public static function run(): void
    {
        $serializer = new Serializer();

        // 创建事件
        $event = new Event(
            name: 'Tech Conference 2024',
            startTime: new \DateTimeImmutable('2024-06-15 09:00:00', new \DateTimeZone('Asia/Shanghai')),
            endTime: new \DateTime('2024-06-15 17:00:00', new \DateTimeZone('Asia/Shanghai'))
        );

        // 序列化事件
        $json = $serializer->toJson($event, JSON_PRETTY_PRINT);
        echo "事件序列化结果:\n";
        echo $json . "\n";

        // 反序列化事件
        $restoredEvent = $serializer->fromJson($json, Event::class);
        echo "\n反序列化后的事件:\n";
        echo "Name: {$restoredEvent->name}\n";
        echo "Start Time: {$restoredEvent->startTime->format('Y-m-d H:i:s P')}\n";
        echo "End Time: " . ($restoredEvent->endTime ? $restoredEvent->endTime->format('Y-m-d H:i:s') : 'null') . "\n";
        echo "Created At: {$restoredEvent->createdAt->format('Y-m-d H:i:s')}\n";

        // 从 RFC3339 字符串反序列化
        $jsonInput = '{"name":"Meeting","startTime":"2024-03-15T14:30:00+08:00"}';
        $fromRfc3339 = $serializer->fromJson($jsonInput, Event::class);
        echo "\n从 RFC3339 字符串反序列化:\n";
        echo "Start Time: {$fromRfc3339->startTime->format('Y-m-d H:i:s P')}\n";

        // 从数组反序列化（兼容 PHP DateTime 数组格式）
        $data = [
            'name' => 'Workshop',
            'startTime' => [
                'date' => '2024-03-15 14:30:00.000000',
                'timezone' => 'Asia/Shanghai',
            ],
        ];
        $fromArray = $serializer->denormalize($data, Event::class);
        echo "\n从数组反序列化:\n";
        echo "Name: {$fromArray->name}\n";
        echo "Start Time: {$fromArray->startTime->format('Y-m-d H:i:s P')}\n";

        // 多个日期时间对象
        $events = [
            new Event('Event 1', new \DateTimeImmutable('2024-01-01 10:00:00')),
            new Event('Event 2', new \DateTimeImmutable('2024-02-01 14:00:00')),
            new Event('Event 3', new \DateTimeImmutable('2024-03-01 09:00:00')),
        ];

        $eventsJson = $serializer->toJson($events);
        echo "\n多个事件序列化:\n";
        echo $eventsJson . "\n";
    }
}

// 如果直接运行此文件
if (php_sapi_name() === 'cli' && realpath($argv[0] ?? '') === __FILE__) {
    require_once __DIR__ . '/../../vendor/autoload.php';
    DateTimeExample::run();
}
