<?php

/*
 * This file is part of the Kuiper package.
 *
 * (c) Ye Wenbin <wenbinye@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace kuiper\cache\stash\driver;

use kuiper\swoole\Coroutine;

/**
 * 文件缓存驱动，支持 Swoole 协程环境.
 *
 * 特性：
 * - 跨进程缓存共享
 * - Swoole 协程安全的文件操作
 * - 基于文件的持久化存储
 * - 自动过期清理
 */
class FileDriver extends AbstractDriver
{
    private const CACHE_FILE_VERSION = 'v1';

    private string $cacheDir;
    private int $defaultTtl;

    protected function setOptions(array $options = []): void
    {
        $this->cacheDir = $options['dir'] ?? sys_get_temp_dir().'/kuiper-cache';
        $this->defaultTtl = $options['ttl'] ?? 3600;

        // 确保缓存目录存在
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0777, true);
        }
    }

    /**
     * 获取缓存数据.
     *
     * @param string $key 缓存键
     *
     * @return array 包含 'data' 和 'expiration' 的数组，未找到或已过期返回空数组
     */
    public function getData(string $key): array
    {
        $filePath = $this->getFilePath($key);

        if (!file_exists($filePath)) {
            return [];
        }

        // 使用协程安全的文件读取
        $content = $this->readFile($filePath);

        if (false === $content) {
            return [];
        }

        $data = json_decode($content, true);
        if (JSON_ERROR_NONE !== json_last_error()) {
            // JSON 解析失败，删除损坏的缓存文件
            @unlink($filePath);

            return [];
        }

        // 检查版本
        if (!isset($data['version']) || self::CACHE_FILE_VERSION !== $data['version']) {
            // 版本不匹配，删除旧版本缓存
            @unlink($filePath);

            return [];
        }

        // 检查是否过期
        if (time() > $data['expiration']) {
            $this->clear($key);

            return [];
        }

        return [
            'data' => $data['data'],
            'expiration' => $data['expiration'],
        ];
    }

    /**
     * 存储缓存数据.
     *
     * @param string $key        缓存键
     * @param mixed  $data       要缓存的数据
     * @param int    $expiration 过期时间戳
     *
     * @return bool 是否存储成功
     */
    public function storeData(string $key, mixed $data, int $expiration): bool
    {
        $filePath = $this->getFilePath($key);
        $tempPath = $filePath.'.tmp.'.getmypid();

        $cacheData = [
            'data' => $data,
            'expiration' => $expiration,
            'version' => self::CACHE_FILE_VERSION,
        ];

        $json = json_encode($cacheData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (false === $json) {
            return false;
        }

        // 使用协程安全的文件写入
        $result = $this->writeFile($tempPath, $json);

        if (false === $result) {
            // 清理临时文件
            @unlink($tempPath);

            return false;
        }

        // 原子性重命名
        if (!rename($tempPath, $filePath)) {
            @unlink($tempPath);

            return false;
        }

        return true;
    }

    /**
     * 清除缓存.
     *
     * @param string|null $key 缓存键，null 表示清空所有缓存
     *
     * @return bool 是否清除成功
     */
    public function clear(?string $key = null): bool
    {
        if (null === $key) {
            // 清空所有缓存
            $files = glob($this->cacheDir.'/*.cache');
            if (false === $files) {
                return true;
            }

            foreach ($files as $file) {
                @unlink($file);
            }

            return true;
        }

        $filePath = $this->getFilePath($key);
        if (file_exists($filePath)) {
            return unlink($filePath);
        }

        return true;
    }

    /**
     * 清理过期的缓存.
     *
     * @return bool 是否清理成功
     */
    public function purge(): bool
    {
        $files = glob($this->cacheDir.'/*.cache');
        if (false === $files) {
            return true;
        }

        $now = time();
        $cleaned = 0;

        foreach ($files as $file) {
            $content = $this->readFile($file);
            if (false === $content) {
                continue;
            }

            $data = json_decode($content, true);
            if (isset($data['expiration']) && $now > $data['expiration']) {
                if (unlink($file)) {
                    ++$cleaned;
                }
            }
        }

        return true;
    }

    /**
     * 生成缓存文件路径.
     *
     * @param string $key 缓存键
     *
     * @return string 文件路径
     */
    private function getFilePath(string $key): string
    {
        $hash = hash('sha256', $key);

        return $this->cacheDir.'/'.$hash.'.cache';
    }

    /**
     * 协程安全的文件读取.
     *
     * @param string $path 文件路径
     *
     * @return string|false 文件内容，失败返回 false
     */
    private function readFile(string $path): string|false
    {
        if (Coroutine::isEnabled()) {
            return \Swoole\Coroutine\System::readFile($path);
        }

        return file_get_contents($path);
    }

    /**
     * 协程安全的文件写入.
     *
     * @param string $path    文件路径
     * @param string $content 文件内容
     *
     * @return int|false 写入的字节数，失败返回 false
     */
    private function writeFile(string $path, string $content): int|false
    {
        if (Coroutine::isEnabled()) {
            return \Swoole\Coroutine\System::writeFile($path, $content);
        }

        return file_put_contents($path, $content, LOCK_EX);
    }
}
