<?php

declare(strict_types=1);

namespace apivalk\apivalk\Cache;

/**
 * The file operations FilesystemCache and PhpFileCache share. Each one is safe when several processes or worker
 * threads use the same directory at once: a write becomes visible only through a rename, a file another process
 * removed first counts as removed, and increments are serialised through one lock file per directory.
 *
 * Errors are caught where another process can legitimately have changed the file in between, including the
 * exceptions a strict error handler makes of suppressed warnings. Every other failure is reported.
 *
 * @internal
 */
final class CacheFiles
{
    private const string LOCK_FILE = '.increment.lock';

    public static function ensureDirectory(string $directory, int $mode): void
    {
        if (is_dir($directory)) {
            return;
        }

        try {
            @mkdir($directory, $mode, true);
        } catch (\Throwable) {
            // Another process may have created it in between; the check below decides.
        }

        if (!is_dir($directory)) {
            throw new \RuntimeException(\sprintf('Cache directory "%s" could not be created', $directory));
        }
    }

    /**
     * Writes to a temporary file of its own and renames it into place, so a reader sees the old or the new
     * content, never a half-written file. The name is random because worker threads share one process id.
     */
    public static function writeAtomically(string $path, string $content): bool
    {
        $temporaryPath = \sprintf('%s.%s.tmp', $path, bin2hex(random_bytes(8)));

        if (file_put_contents($temporaryPath, $content) === false) {
            return false;
        }

        if (!rename($temporaryPath, $path)) {
            self::delete($temporaryPath);

            return false;
        }

        return true;
    }

    /**
     * The content of the file, or null when it does not exist (also when another process removed it between
     * the check and the read).
     *
     * @throws \RuntimeException when the file exists but cannot be read, e.g. wrong permissions after a deploy
     */
    public static function read(string $path): ?string
    {
        if (!is_file($path)) {
            return null;
        }

        try {
            $content = @file_get_contents($path);
        } catch (\Throwable $throwable) {
            if (!self::exists($path)) {
                return null;
            }

            throw new \RuntimeException(\sprintf('Cache file "%s" could not be read', $path), 0, $throwable);
        }

        if ($content === false) {
            if (!self::exists($path)) {
                return null;
            }

            throw new \RuntimeException(\sprintf('Cache file "%s" could not be read', $path));
        }

        return $content;
    }

    /** Asks the filesystem, not PHP's stat cache, which may still remember a file another process removed. */
    public static function exists(string $path): bool
    {
        clearstatcache(true, $path);

        return is_file($path);
    }

    /** True when the file is gone afterwards, whoever removed it. */
    public static function delete(string $path): bool
    {
        try {
            if (@unlink($path)) {
                return true;
            }
        } catch (\Throwable) {
            // A strict error handler promotes the warning of a file another process already removed.
        }

        return !self::exists($path);
    }

    /**
     * Adds one to the integer item under $key inside an exclusive lock, so concurrent increments are never
     * lost. A missing, expired or non-integer item starts a new window at 1 with $ttlInSeconds; an existing one
     * keeps its window (createdAt and ttl).
     */
    public static function increment(CacheInterface $cache, string $directory, string $key, int $ttlInSeconds): CacheItem
    {
        $lockPath = \sprintf('%s/%s', $directory, self::LOCK_FILE);
        $lock = fopen($lockPath, 'c');
        if ($lock === false) {
            throw new \RuntimeException(\sprintf('Cache lock file "%s" could not be opened', $lockPath));
        }

        try {
            if (!flock($lock, LOCK_EX)) {
                throw new \RuntimeException(\sprintf('Cache lock file "%s" could not be locked', $lockPath));
            }

            $current = $cache->get($key);
            $cacheItem = $current instanceof CacheItem && \is_int($current->getValue())
                ? new CacheItem($key, $current->getValue() + 1, $current->getTtl(), $current->getCreatedAt())
                : new CacheItem($key, 1, $ttlInSeconds);

            if (!$cache->set($cacheItem)) {
                throw new \RuntimeException(\sprintf('Cache item "%s" could not be written', $key));
            }

            return $cacheItem;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
