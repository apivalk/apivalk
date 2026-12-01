<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Cache;

use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Cache\FilesystemCache;
use apivalk\apivalk\Cache\CacheItem;

final class FilesystemCacheTest extends TestCase
{
    use ConcurrentCacheProcessesTrait;

    private string $cacheDir;

    protected function setUp(): void
    {
        $this->cacheDir = sys_get_temp_dir() . '/apivalk_cache_test_' . uniqid();
    }

    protected function tearDown(): void
    {
        if (is_dir($this->cacheDir)) {
            $files = glob($this->cacheDir . '/{*,.*.lock}', GLOB_BRACE) ?: [];
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            rmdir($this->cacheDir);
        }
    }

    public function testConstructorCreatesDirectory(): void
    {
        new FilesystemCache($this->cacheDir);
        $this->assertDirectoryExists($this->cacheDir);
    }

    public function testSetAndGet(): void
    {
        $cache = new FilesystemCache($this->cacheDir, 300);
        $item = new CacheItem('test_key', 'test_value');

        $this->assertSame(300, $cache->getDefaultCacheLifetime());
        $this->assertTrue($cache->set($item));
        $retrieved = $cache->get('test_key');

        $this->assertInstanceOf(CacheItem::class, $retrieved);
        $this->assertEquals('test_value', $retrieved->getValue());
    }

    public function testGetNonExistent(): void
    {
        $cache = new FilesystemCache($this->cacheDir);
        $this->assertNull($cache->get('non_existent'));
    }

    public function testHas(): void
    {
        $cache = new FilesystemCache($this->cacheDir);
        $item = new CacheItem('test_key', 'test_value');

        $this->assertFalse($cache->has('test_key'));
        $cache->set($item);
        $this->assertTrue($cache->has('test_key'));
    }

    public function testDelete(): void
    {
        $cache = new FilesystemCache($this->cacheDir);
        $item = new CacheItem('test_key', 'test_value');

        $cache->set($item);
        $this->assertTrue($cache->has('test_key'));

        $this->assertTrue($cache->delete('test_key'));
        $this->assertFalse($cache->has('test_key'));
    }

    public function testClear(): void
    {
        $cache = new FilesystemCache($this->cacheDir);
        $cache->set(new CacheItem('key1', 'val1'));
        $cache->set(new CacheItem('key2', 'val2'));

        $this->assertTrue($cache->has('key1'));
        $this->assertTrue($cache->has('key2'));

        $cache->clear();

        $this->assertFalse($cache->has('key1'));
        $this->assertFalse($cache->has('key2'));
    }

    public function testDeleteReturnsTrueWhenFileAlreadyGone(): void
    {
        $cache = new FilesystemCache($this->cacheDir);

        $this->assertTrue($cache->delete('never_existed'));
    }

    public function testDeleteSurvivesHandlerThatPromotesWarningToException(): void
    {
        $cache = new FilesystemCache($this->cacheDir);
        $cache->set(new CacheItem('racy_key', 'value'));

        $reflection = new \ReflectionMethod(FilesystemCache::class, 'getCacheFilePath');
        $path = $reflection->invoke($cache, 'racy_key');

        // Simulate a concurrent process winning the unlink race after our guard would have passed.
        $this->assertFileExists($path);
        unlink($path);

        // Like a strict app error handler: promote every PHP warning to an exception, ignoring @-suppression.
        set_error_handler(static function (int $errno, string $message): bool {
            throw new \ErrorException($message, 0, $errno);
        });

        try {
            $result = $cache->delete('racy_key');
        } finally {
            restore_error_handler();
        }

        $this->assertTrue($result, 'delete() must report success when the file is already gone');
    }

    public function testClearSurvivesHandlerThatPromotesWarningToException(): void
    {
        $cache = new FilesystemCache($this->cacheDir);
        $cache->set(new CacheItem('key1', 'val1'));
        $cache->set(new CacheItem('key2', 'val2'));

        set_error_handler(static function (int $errno, string $message): bool {
            throw new \ErrorException($message, 0, $errno);
        });

        try {
            // Remove the files out from under clear() to mimic a concurrent deletion.
            foreach (glob($this->cacheDir . '/*.cache') as $file) {
                unlink($file);
            }
            $cache->clear();
        } finally {
            restore_error_handler();
        }

        $this->assertFalse($cache->has('key1'));
        $this->assertFalse($cache->has('key2'));
    }

    public function testTtlValidation(): void
    {
        $cache = new FilesystemCache($this->cacheDir);
        $createdAt = new \DateTime('2026-01-04T12:00:00Z');
        $item = new CacheItem('expired', 'value', 60, $createdAt);
        $cache->set($item);

        $this->assertFalse($cache->has('expired'));
        $this->assertNull($cache->get('expired'));
    }

    public function testACorruptFileIsAMissAndIsRemoved(): void
    {
        $cache = new FilesystemCache($this->cacheDir);
        $path = \sprintf('%s/%s.cache', $this->cacheDir, hash('sha256', 'torn'));
        file_put_contents($path, '{"key":"torn","ttl":null,"val');

        $this->assertNull($cache->get('torn'));
        $this->assertFileDoesNotExist($path);
    }

    public function testAnItemWithAnUnreadableCreatedAtIsAMiss(): void
    {
        $cache = new FilesystemCache($this->cacheDir);
        $path = \sprintf('%s/%s.cache', $this->cacheDir, hash('sha256', 'stale'));
        file_put_contents($path, '{"key":"stale","ttl":60,"value":1,"createdAt":"yesterday"}');

        // falling back to "now" would keep the item fresh forever
        $this->assertNull($cache->get('stale'));
    }

    public function testIncrementStartsAWindowAtOneAndCountsOn(): void
    {
        $cache = new FilesystemCache($this->cacheDir);

        $first = $cache->increment('hits', 60);
        $second = $cache->increment('hits', 60);

        $this->assertSame(1, $first->getValue());
        $this->assertSame(2, $second->getValue());
        $this->assertSame(60, $second->getTtl());
        $this->assertSame(
            $first->getCreatedAt()->getTimestamp(),
            $second->getCreatedAt()->getTimestamp(),
            'the window keeps its start'
        );
    }

    public function testIncrementStartsANewWindowOnceTheOldOneExpired(): void
    {
        $cache = new FilesystemCache($this->cacheDir);
        $cache->set(new CacheItem('hits', 41, 60, new \DateTimeImmutable('-2 minutes')));

        $this->assertSame(1, $cache->increment('hits', 60)->getValue());
    }

    public function testConcurrentIncrementsFromSeveralProcessesAreNeverLost(): void
    {
        new FilesystemCache($this->cacheDir);

        $this->runInParallelProcesses(
            FilesystemCache::class,
            $this->cacheDir,
            'for ($i = 0; $i < 50; $i++) { $cache->increment("hits", 60); }',
            4
        );

        $this->assertSame(200, new FilesystemCache($this->cacheDir)->get('hits')?->getValue());
    }

    public function testConcurrentWritesOfOneKeyNeverLeaveAHalfWrittenFile(): void
    {
        new FilesystemCache($this->cacheDir);

        $this->runInParallelProcesses(
            FilesystemCache::class,
            $this->cacheDir,
            'for ($i = 0; $i < 50; $i++) {'
            . ' $cache->set(new \\apivalk\\apivalk\\Cache\\CacheItem("index", str_repeat((string)$process, 20000)));'
            . ' if (!$cache->get("index") instanceof \\apivalk\\apivalk\\Cache\\CacheItem) { exit(1); }'
            . ' }',
            4
        );

        $this->assertSame(20000, \strlen(new FilesystemCache($this->cacheDir)->get('index')?->getValue()));
        $this->assertSame([], glob($this->cacheDir . '/*.tmp'), 'no temporary file is left behind');
    }

    public function testADirectoryThatCannotBeCreatedFailsLoudly(): void
    {
        mkdir($this->cacheDir);
        touch($this->cacheDir . '/a-file');

        $this->expectExceptionMessageIsOrContains('could not be created');

        new FilesystemCache($this->cacheDir . '/a-file/cache');
    }
}
