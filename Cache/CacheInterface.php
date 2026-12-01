<?php

declare(strict_types=1);

namespace apivalk\apivalk\Cache;

interface CacheInterface
{
    public const CREATED_AT_FORMAT = 'Y-m-d\TH:i:s\Z';

    public function get(string $key): ?CacheItem;

    public function set(CacheItem $cacheItem): bool;

    /**
     * Adds one to the integer item under $key and returns the new item, atomically: concurrent increments of
     * the same key from other processes are never lost. A missing or expired item starts a new window at 1 that
     * lives $ttlInSeconds; an existing one keeps its createdAt and ttl. A Redis or Memcached implementation maps
     * this onto INCR.
     */
    public function increment(string $key, int $ttlInSeconds): CacheItem;

    public function delete(string $key): bool;

    public function clear(): void;

    public function has(string $key): bool;

    public function getDefaultCacheLifetime(): int;
}
