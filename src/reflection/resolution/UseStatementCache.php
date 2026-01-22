<?php

declare(strict_types=1);

namespace kuiper\reflection\resolution;

use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Caches parsed use statements to avoid reparsing files.
 */
class UseStatementCache
{
    private const CACHE_VERSION = 'v1';
    private const CACHE_TTL = 3600; // 1 hour

    private UseStatementParser $parser;
    private LoggerInterface $logger;

    /** @var array<string, UseStatementMap> */
    private array $memoryCache = [];

    public function __construct(
        ?UseStatementParser $parser = null,
        ?LoggerInterface $logger = null,
    ) {
        $this->parser = $parser ?? new UseStatementParser();
        $this->logger = $logger ?? new NullLogger();
    }

    /**
     * Gets use statements for a file, using cache if available.
     *
     * @param string                      $filePath File path
     * @param CacheItemPoolInterface|null $cache    Optional PSR-6 cache
     *
     * @return UseStatementMap
     */
    public function getUseStatements(string $filePath, ?CacheItemPoolInterface $cache = null): UseStatementMap
    {
        // Check memory cache first
        if (isset($this->memoryCache[$filePath])) {
            return $this->memoryCache[$filePath];
        }

        // Check persistent cache if available
        if (null !== $cache) {
            $cached = $this->getFromPersistentCache($filePath, $cache);
            if (null !== $cached) {
                $this->memoryCache[$filePath] = $cached;

                return $cached;
            }
        }

        // Parse file
        $useStatementMap = $this->parser->parseFile($filePath);
        $this->memoryCache[$filePath] = $useStatementMap;

        // Save to persistent cache
        if (null !== $cache) {
            $this->saveToPersistentCache($filePath, $useStatementMap, $cache);
        }

        return $useStatementMap;
    }

    /**
     * Clears memory cache.
     */
    public function clearMemoryCache(): void
    {
        $this->memoryCache = [];
    }

    private function getFromPersistentCache(string $filePath, CacheItemPoolInterface $cache): ?UseStatementMap
    {
        $cacheKey = $this->getCacheKey($filePath);
        $item = $cache->getItem($cacheKey);

        if (!$item->isHit()) {
            return null;
        }

        $cached = $item->get();

        // Validate file hasn't changed
        if (!file_exists($filePath)) {
            $cache->deleteItem($cacheKey);

            return null;
        }

        if (isset($cached['fileMTime']) && filemtime($filePath) > $cached['fileMTime']) {
            $cache->deleteItem($cacheKey);

            return null;
        }

        return UseStatementMap::fromArray($cached['map'] ?? []);
    }

    private function saveToPersistentCache(
        string $filePath,
        UseStatementMap $map,
        CacheItemPoolInterface $cache,
    ): void {
        $cacheKey = $this->getCacheKey($filePath);

        $data = [
            'map' => $map->toArray(),
            'fileMTime' => filemtime($filePath),
            'version' => self::CACHE_VERSION,
        ];

        try {
            $cache->save(
                $cache->getItem($cacheKey)
                    ->set($data)
                    ->expiresAfter(self::CACHE_TTL)
            );
        } catch (\Throwable $e) {
            $this->logger->warning('Failed to cache use statements', [
                'file' => $filePath,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function getCacheKey(string $filePath): string
    {
        return self::CACHE_VERSION.':use:'.hash('sha256', $filePath);
    }
}
