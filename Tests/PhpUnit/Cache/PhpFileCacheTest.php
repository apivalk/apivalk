<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Cache;

use apivalk\apivalk\Cache\CacheItem;
use apivalk\apivalk\Cache\PhpFileCache;
use PHPUnit\Framework\TestCase;

final class PhpFileCacheTest extends TestCase
{
    use ConcurrentCacheProcessesTrait;

    private string $cacheDir;

    #[\Override]
    protected function setUp(): void
    {
        $this->cacheDir = sys_get_temp_dir() . '/apivalk_php_cache_test_' . uniqid();
    }

    #[\Override]
    protected function tearDown(): void
    {
        foreach (glob($this->cacheDir . '/{*,.*.lock}', GLOB_BRACE) ?: [] as $file) {
            unlink($file);
        }

        if (is_dir($this->cacheDir)) {
            rmdir($this->cacheDir);
        }
    }

    public function testValuesSurviveTheRoundTrip(): void
    {
        $cache = new PhpFileCache($this->cacheDir, 300);
        $createdAt = new \DateTimeImmutable('2030-01-01T00:00:00Z');

        $this->assertTrue($cache->set(new CacheItem('json', '{"a":1}', 60, $createdAt)));
        $this->assertTrue($cache->set(new CacheItem('array', ['keys' => [['kid' => 'a']], 'n' => 1.5, 'ok' => true])));
        $this->assertTrue($cache->set(new CacheItem('count', 3)));

        $json = $cache->get('json');
        $this->assertSame('{"a":1}', $json?->getValue());
        $this->assertSame(60, $json?->getTtl());
        $this->assertEquals($createdAt, $json?->getCreatedAt());
        $this->assertSame(['keys' => [['kid' => 'a']], 'n' => 1.5, 'ok' => true], $cache->get('array')?->getValue());
        $this->assertSame(3, $cache->get('count')?->getValue());
        $this->assertSame(300, $cache->getDefaultCacheLifetime());
    }

    /**
     * OPcache keeps the compiled file; without invalidation a rewrite would serve the old value.
     */
    public function testOverwritingAKeyReturnsTheNewValue(): void
    {
        $cache = new PhpFileCache($this->cacheDir);

        $cache->set(new CacheItem('index', 'first'));
        $this->assertSame('first', $cache->get('index')?->getValue());

        $cache->set(new CacheItem('index', 'second'));
        $this->assertSame('second', $cache->get('index')?->getValue());
    }

    /**
     * PHPUnit runs without OPcache, so the invalidation is checked in a child process that has it on and
     * caches freshly written files right away.
     */
    public function testOverwritingAKeyReturnsTheNewValueWithOpcacheEnabled(): void
    {
        $script = sprintf(
            <<<'PHP'
                require %s;
                $cache = new apivalk\apivalk\Cache\PhpFileCache(%s);
                $cache->set(new apivalk\apivalk\Cache\CacheItem('index', 'first'));
                $cache->get('index');
                $cache->set(new apivalk\apivalk\Cache\CacheItem('index', 'second'));
                echo $cache->get('index')?->getValue();
                PHP,
            var_export(\dirname(__DIR__, 3) . '/vendor/autoload.php', true),
            var_export($this->cacheDir, true)
        );

        $output = shell_exec(\sprintf(
            '%s -d opcache.enable_cli=1 -d opcache.validate_timestamps=0 -d opcache.file_update_protection=0 -r %s',
            escapeshellarg(PHP_BINARY),
            escapeshellarg($script)
        ));

        $this->assertSame('second', $output);
    }

    public function testMissingAndExpiredItemsAreAMiss(): void
    {
        $cache = new PhpFileCache($this->cacheDir);
        $cache->set(new CacheItem('old', 'value', 60, new \DateTimeImmutable('-2 minutes')));

        $this->assertNull($cache->get('missing'));
        $this->assertFalse($cache->has('missing'));
        $this->assertNull($cache->get('old'));
        $this->assertFalse($cache->has('old'));
    }

    public function testDeleteAndHas(): void
    {
        $cache = new PhpFileCache($this->cacheDir);
        $cache->set(new CacheItem('key', 'value'));

        $this->assertTrue($cache->has('key'));
        $this->assertTrue($cache->delete('key'));
        $this->assertFalse($cache->has('key'));
        $this->assertTrue($cache->delete('key'));
    }

    /**
     * The directory may be shared; clear() must only remove what this cache wrote.
     */
    public function testClearLeavesForeignFilesAlone(): void
    {
        $cache = new PhpFileCache($this->cacheDir);
        $cache->set(new CacheItem('key', 'value'));
        file_put_contents($this->cacheDir . '/bootstrap.php', '<?php return 1;');

        $cache->clear();

        $this->assertNull($cache->get('key'));
        $this->assertFileExists($this->cacheDir . '/bootstrap.php');
    }

    public function testObjectsAreRejectedBecauseTheyCannotBeExported(): void
    {
        $cache = new PhpFileCache($this->cacheDir);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('only stores scalars, arrays and null');

        $cache->set(new CacheItem('object', ['nested' => new \DateTimeImmutable()]));
    }

    public function testATornFileIsAMissAndIsRemoved(): void
    {
        $cache = new PhpFileCache($this->cacheDir);
        $path = \sprintf('%s/%s.cache.php', $this->cacheDir, hash('sha256', 'torn'));
        file_put_contents($path, "<?php\n\nreturn array (\n  'key' => 'torn',");

        $this->assertNull($cache->get('torn'));
        $this->assertFileDoesNotExist($path);
    }

    public function testAnItemWithAnUnreadableCreatedAtIsAMiss(): void
    {
        $cache = new PhpFileCache($this->cacheDir);
        $path = \sprintf('%s/%s.cache.php', $this->cacheDir, hash('sha256', 'stale'));
        file_put_contents(
            $path,
            "<?php return ['key' => 'stale', 'ttl' => 60, 'value' => 1, 'createdAt' => 'yesterday'];"
        );

        $this->assertNull($cache->get('stale'));
    }

    public function testTheDirectoryOfExecutableFilesIsNotWritableForOthers(): void
    {
        new PhpFileCache($this->cacheDir);

        $this->assertSame(0, fileperms($this->cacheDir) & 0o007);
    }

    public function testDeleteAndClearSurviveAHandlerThatPromotesWarnings(): void
    {
        $cache = new PhpFileCache($this->cacheDir);
        $cache->set(new CacheItem('key1', 'val1'));
        $cache->set(new CacheItem('key2', 'val2'));

        // like a strict app error handler: every warning becomes an exception, @ included
        set_error_handler(static function (int $errno, string $message): bool {
            throw new \ErrorException($message, 0, $errno);
        });

        try {
            // another process removes the files first
            foreach (glob($this->cacheDir . '/*.cache.php') ?: [] as $file) {
                unlink($file);
            }

            $deleted = $cache->delete('key1');
            $cache->clear();
        } finally {
            restore_error_handler();
        }

        $this->assertTrue($deleted);
        $this->assertFalse($cache->has('key2'));
    }

    public function testIncrementStartsAWindowAtOneAndCountsOn(): void
    {
        $cache = new PhpFileCache($this->cacheDir);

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
        $cache = new PhpFileCache($this->cacheDir);
        $cache->set(new CacheItem('hits', 41, 60, new \DateTimeImmutable('-2 minutes')));

        $this->assertSame(1, $cache->increment('hits', 60)->getValue());
    }

    public function testConcurrentIncrementsFromSeveralProcessesAreNeverLost(): void
    {
        new PhpFileCache($this->cacheDir);

        $this->runInParallelProcesses(
            PhpFileCache::class,
            $this->cacheDir,
            'for ($i = 0; $i < 50; $i++) { $cache->increment("hits", 60); }',
            4
        );

        $this->assertSame(200, new PhpFileCache($this->cacheDir)->get('hits')?->getValue());
    }

    public function testConcurrentWritesOfOneKeyNeverLeaveAHalfWrittenFile(): void
    {
        new PhpFileCache($this->cacheDir);

        $this->runInParallelProcesses(
            PhpFileCache::class,
            $this->cacheDir,
            'for ($i = 0; $i < 50; $i++) {'
            . ' $cache->set(new \\apivalk\\apivalk\\Cache\\CacheItem("index", str_repeat((string)$process, 20000)));'
            . ' if (!$cache->get("index") instanceof \\apivalk\\apivalk\\Cache\\CacheItem) { exit(1); }'
            . ' }',
            4
        );

        $this->assertSame(20000, \strlen(new PhpFileCache($this->cacheDir)->get('index')?->getValue()));
        $this->assertSame([], glob($this->cacheDir . '/*.tmp'), 'no temporary file is left behind');
    }

    public function testADirectoryThatCannotBeCreatedFailsLoudly(): void
    {
        mkdir($this->cacheDir);
        touch($this->cacheDir . '/a-file');

        $this->expectExceptionMessageIsOrContains('could not be created');

        new PhpFileCache($this->cacheDir . '/a-file/cache');
    }
}
