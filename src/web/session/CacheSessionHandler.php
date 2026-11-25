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

namespace kuiper\web\session;

use Psr\Cache\CacheItemPoolInterface;

/**
 * Use cache component as session storage.
 */
class CacheSessionHandler implements \SessionHandlerInterface, \SessionIdInterface
{
    /**
     * @var int
     */
    private readonly int $lifetime;

    /**
     * @var string cache prefix
     */
    private readonly string $prefix;

    public function __construct(
        private readonly CacheItemPoolInterface $cache,
        array $options = [],
    ) {
        $this->prefix = $options['prefix'] ?? 'session_';
        $this->lifetime = (int) ($options['lifetime'] ?? 3600);
    }

    /**
     * {@inheritdoc}
     *
     * @SuppressWarnings("unused")
     */
    public function open(string $path, string $name): bool
    {
        return true;
    }

    /**
     * {@inheritdoc}
     *
     * @SuppressWarnings("CamelCaseMethodName")
     */
    public function create_sid(): string
    {
        $len = (int) ini_get('session.sid_length');
        if (empty($len)) {
            $len = 48;
        }
        // 检查 sid 长度，必须在 32~128 之间，符合 CacheStoreSession 的约束
        if ($len < 32 || $len > 128) {
            throw new \RuntimeException("session.sid_length must be between 32 and 128. Current: $len");
        }

        // 使用 cryptographically secure 的随机数生成器
        // random_bytes 比 uniqid + hash 更安全,具有更高的熵值
        return bin2hex(random_bytes((int) ceil($len / 2)));
    }

    /**
     * 校验 session id 格式（PHP 8.4+ 要求，PHP 9 起为必选方法）.
     */
    public function validateId(string $id): bool
    {
        return 1 === preg_match('/^[A-Za-z0-9,_-]{22,256}$/', $id);
    }

    /**
     * {@inheritdoc}
     */
    public function close(): bool
    {
        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function read(string $id): string|false
    {
        return $this->cache->getItem($this->prefix.$id)->get() ?? '';
    }

    /**
     * {@inheritdoc}
     */
    public function write(string $id, string $data): bool
    {
        $item = $this->cache->getItem($this->prefix.$id);
        $item->expiresAfter($this->lifetime);
        $this->cache->save($item->set($data));

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function destroy(string $id): bool
    {
        $this->cache->deleteItem($this->prefix.$id);

        return true;
    }

    /**
     * {@inheritdoc}
     *
     * @SuppressWarnings("ShortMethodName")
     */
    public function gc(int $max_lifetime): int|false
    {
        return 0;
    }
}
