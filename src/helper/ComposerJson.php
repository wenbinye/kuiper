<?php

declare(strict_types=1);

namespace kuiper\helper;

class ComposerJson
{
    public static function read(?string $file = null): Config
    {
        if (null === $file) {
            $file = self::detect();
        }
        if (!is_readable($file)) {
            throw new \InvalidArgumentException('Cannot read composer.json');
        }

        try {
            $content = file_get_contents($file);
            $json = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \InvalidArgumentException("Failed to parse composer.json from {$file}: {$e->getMessage()}", 0, $e);
        }

        if (empty($json)) {
            throw new \InvalidArgumentException("invalid composer.json read from {$file}");
        }

        return Config::create($json);
    }

    public static function detect(?string $basePath = null): string
    {
        if (null === $basePath) {
            $basePath = getcwd();
        }
        $basePath = realpath($basePath);
        while (!file_exists($basePath.'/composer.json')) {
            $parentDir = dirname($basePath);
            if ($parentDir === $basePath) {
                throw new \InvalidArgumentException('Cannot detect project path, is there composer.json in current directory?');
            }
            $basePath = $parentDir;
        }

        return $basePath.'/composer.json';
    }
}
