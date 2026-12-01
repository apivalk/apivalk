<?php

declare(strict_types=1);

namespace apivalk\apivalk\Cache;

/**
 * Stores each item as a PHP file that returns an array. OPcache keeps compiled files in shared memory, so
 * reading an item costs no file I/O and no JSON decoding once it is warm, under FPM as well as in workers.
 *
 * Meant for data that is written rarely and read on every request, above all the route index. Every write
 * invalidates the OPcache entry, so frequently changing data such as rate limit counters belongs in another
 * cache. Only scalars, arrays and null can be stored, because the file is generated with var_export().
 * Whoever can write to the directory can run code, so it must not be writable by untrusted users.
 */
final readonly class PhpFileCache implements CacheInterface
{
    private const string SUFFIX = '.cache.php';

    public function __construct(private string $cacheDir, private int $defaultCacheLifetime = 600)
    {
        // The files are executed, so only the owner and its group may write into the directory.
        CacheFiles::ensureDirectory($this->cacheDir, 0750);
    }

    #[\Override]
    public function getDefaultCacheLifetime(): int
    {
        return $this->defaultCacheLifetime;
    }

    #[\Override]
    public function get(string $key): ?CacheItem
    {
        $path = $this->path($key);
        if (!is_file($path)) {
            return null;
        }

        try {
            $data = @include $path;
        } catch (\ParseError) {
            // A file no write of this class can produce (truncated, edited by hand): drop it, it never heals.
            $this->forget($path);

            return null;
        } catch (\Throwable $throwable) {
            // Another process may expire the file between is_file() and the include; that is a miss.
            if (!CacheFiles::exists($path)) {
                return null;
            }

            throw new \RuntimeException(\sprintf('Cache file "%s" could not be read', $path), 0, $throwable);
        }

        $cacheItem = $this->toCacheItem($data);
        if (!$cacheItem instanceof CacheItem) {
            // An include of a file that vanished meanwhile returns false; anything else is a foreign file.
            if (CacheFiles::exists($path)) {
                $this->forget($path);
            }

            return null;
        }

        $expiresAt = $cacheItem->getExpiresAt();
        if ($expiresAt instanceof \DateTimeImmutable && $expiresAt->getTimestamp() < time()) {
            $this->forget($path);

            return null;
        }

        return $cacheItem;
    }

    #[\Override]
    public function set(CacheItem $cacheItem): bool
    {
        $value = $cacheItem->getValue();
        if (!$this->isExportable($value)) {
            throw new \InvalidArgumentException(\sprintf(
                '%s only stores scalars, arrays and null, the value of "%s" contains something else',
                self::class,
                $cacheItem->getKey()
            ));
        }

        $code = \sprintf("<?php\n\nreturn %s;\n", var_export([
            'key' => $cacheItem->getKey(),
            'ttl' => $cacheItem->getTtl(),
            'value' => $value,
            'createdAt' => $cacheItem->getCreatedAt()->format(CacheInterface::CREATED_AT_FORMAT),
        ], true));

        $path = $this->path($cacheItem->getKey());
        if (!CacheFiles::writeAtomically($path, $code)) {
            return false;
        }

        // OPcache would otherwise keep serving the previous version of the file.
        opcache_invalidate($path, true);

        return true;
    }

    #[\Override]
    public function increment(string $key, int $ttlInSeconds): CacheItem
    {
        return CacheFiles::increment($this, $this->cacheDir, $key, $ttlInSeconds);
    }

    #[\Override]
    public function delete(string $key): bool
    {
        return $this->forget($this->path($key));
    }

    #[\Override]
    public function clear(): void
    {
        foreach (glob(\sprintf('%s/*%s', $this->cacheDir, self::SUFFIX)) ?: [] as $file) {
            $this->forget($file);
        }
    }

    #[\Override]
    public function has(string $key): bool
    {
        return $this->get($key) instanceof CacheItem;
    }

    private function forget(string $path): bool
    {
        $deleted = CacheFiles::delete($path);
        opcache_invalidate($path, true);

        return $deleted;
    }

    /** The item a file of this class returns, or null for anything else (an unparsable createdAt included). */
    private function toCacheItem(mixed $data): ?CacheItem
    {
        if (!\is_array($data)
            || !\is_string($data['key'] ?? null)
            || !\is_string($data['createdAt'] ?? null)
            || !\array_key_exists('value', $data)
        ) {
            return null;
        }

        $createdAt = \DateTimeImmutable::createFromFormat(
            CacheInterface::CREATED_AT_FORMAT,
            $data['createdAt'],
            new \DateTimeZone('UTC')
        );
        if ($createdAt === false) {
            return null;
        }

        $ttl = $data['ttl'] ?? null;

        return new CacheItem($data['key'], $data['value'], \is_int($ttl) ? $ttl : null, $createdAt);
    }

    private function path(string $key): string
    {
        return \sprintf('%s/%s%s', $this->cacheDir, hash('sha256', $key), self::SUFFIX);
    }

    private function isExportable(mixed $value): bool
    {
        if (\is_array($value)) {
            return array_all($value, fn(mixed $item): bool => $this->isExportable($item));
        }

        return $value === null || \is_scalar($value);
    }
}
