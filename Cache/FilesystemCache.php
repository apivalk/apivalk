<?php

declare(strict_types=1);

namespace apivalk\apivalk\Cache;

/**
 * Stores each item as a JSON file. Safe for several processes and worker threads on one directory: writes are
 * atomic renames, a file that is corrupt or vanishes mid-read is a miss, and increment() is serialised by a lock.
 */
class FilesystemCache implements CacheInterface
{
    public function __construct(private readonly string $cacheDir, private readonly int $defaultCacheLifetime = 600)
    {
        CacheFiles::ensureDirectory($this->cacheDir, 0777);
    }

    #[\Override]
    public function getDefaultCacheLifetime(): int
    {
        return $this->defaultCacheLifetime;
    }

    #[\Override]
    public function get(string $key): ?CacheItem
    {
        $path = $this->getCacheFilePath($key);
        $json = CacheFiles::read($path);
        if ($json === null) {
            return null;
        }

        $cacheItem = CacheItem::byJson($json);
        if (!$cacheItem instanceof CacheItem) {
            // A file no write of this class can produce (truncated, edited by hand): drop it, it never heals.
            CacheFiles::delete($path);

            return null;
        }

        if ($this->isExpired($cacheItem)) {
            CacheFiles::delete($path);

            return null;
        }

        return $cacheItem;
    }

    #[\Override]
    public function set(CacheItem $cacheItem): bool
    {
        return CacheFiles::writeAtomically($this->getCacheFilePath($cacheItem->getKey()), $cacheItem->toJson());
    }

    #[\Override]
    public function increment(string $key, int $ttlInSeconds): CacheItem
    {
        return CacheFiles::increment($this, $this->cacheDir, $key, $ttlInSeconds);
    }

    #[\Override]
    public function delete(string $key): bool
    {
        return CacheFiles::delete($this->getCacheFilePath($key));
    }

    #[\Override]
    public function clear(): void
    {
        foreach (glob(\sprintf('%s/*.cache', $this->cacheDir)) ?: [] as $file) {
            CacheFiles::delete($file);
        }
    }

    #[\Override]
    public function has(string $key): bool
    {
        return $this->get($key) instanceof CacheItem;
    }

    private function getCacheFilePath(string $key): string
    {
        return \sprintf('%s/%s.cache', $this->cacheDir, hash('sha256', $key));
    }

    private function isExpired(CacheItem $cacheItem): bool
    {
        $expiresAt = $cacheItem->getExpiresAt();

        return $expiresAt instanceof \DateTimeImmutable && $expiresAt->getTimestamp() < time();
    }
}
