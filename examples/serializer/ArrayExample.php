<?php

declare(strict_types=1);

namespace examples\serializer;

use kuiper\serializer\Serializer;

/**
 * 团队成员
 */
class TeamMember
{
    public function __construct(
        public readonly string $name,
        public readonly string $role,
        public readonly int $yearsOfExperience
    ) {
    }
}

/**
 * 项目
 */
class Project
{
    /**
     * @param TeamMember[] $members
     * @param array<string, string> $metadata
     */
    public function __construct(
        public readonly string $name,
        public readonly array $members,
        public readonly array $metadata
    ) {
    }
}

/**
 * 数组处理示例
 */
class ArrayExample
{
    public static function run(): void
    {
        $serializer = new Serializer();

        // 创建团队成员数组
        $members = [
            new TeamMember('Alice', 'Lead Developer', 8),
            new TeamMember('Bob', 'Backend Developer', 5),
            new TeamMember('Charlie', 'Frontend Developer', 3),
        ];

        // 序列化对象数组
        $json = $serializer->toJson($members);
        echo "对象数组序列化:\n";
        echo $json . "\n";

        // 反序列化对象数组
        $restoredMembers = $serializer->fromJson($json, 'array<' . TeamMember::class . '>');
        echo "\n反序列化后的团队成员:\n";
        foreach ($restoredMembers as $member) {
            echo "- {$member->name} ({$member->role}, {$member->yearsOfExperience} years)\n";
        }

        // 创建包含数组的项目
        $project = new Project(
            name: 'Kuiper Framework',
            members: $members,
            metadata: [
                'department' => 'Engineering',
                'priority' => 'High',
                'budget' => '1000000',
            ]
        );

        // 序列化包含数组的项目
        $projectJson = $serializer->toJson($project, JSON_PRETTY_PRINT);
        echo "\n项目序列化结果:\n";
        echo $projectJson . "\n";

        // 反序列化项目
        $restoredProject = $serializer->fromJson($projectJson, Project::class);
        echo "\n反序列化后的项目:\n";
        echo "Name: {$restoredProject->name}\n";
        echo "Members count: " . count($restoredProject->members) . "\n";
        echo "Department: {$restoredProject->metadata['department']}\n";
    }
}

// 如果直接运行此文件
if (php_sapi_name() === 'cli' && realpath($argv[0] ?? '') === __FILE__) {
    require_once __DIR__ . '/../../vendor/autoload.php';
    ArrayExample::run();
}
