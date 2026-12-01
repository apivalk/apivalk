<?php

declare(strict_types=1);

namespace Tests\Integration\RealWorld\Tests;

use apivalk\apivalk\Cache\PhpFileCache;
use PHPUnit\Framework\TestCase;
use Tests\Integration\RealWorld\Bootstrap\ApiFactory;
use Tests\Integration\RealWorld\Bootstrap\RequestTrait;

/**
 * The route index and the serialized routes are what PhpFileCache is built for; the whole RealWorld API has
 * to route through it exactly like through the in-memory cache.
 */
final class PhpFileCacheIntegrationTest extends TestCase
{
    use RequestTrait;

    private string $cacheDir;

    public function testRequestsAreRoutedThroughThePhpFileCache(): void
    {
        $this->cacheDir = sys_get_temp_dir() . '/apivalk_php_cache_integration_' . uniqid();
        $this->apivalk = ApiFactory::create(new PhpFileCache($this->cacheDir));

        $this->assertSame(200, $this->makeRequest('GET', '/v1/api/customers', [], [], 'admin-token')->getStatusCode());
        $this->assertSame(404, $this->makeRequest('GET', '/v1/api/unknown', [], [], 'admin-token')->getStatusCode());
        $this->assertNotEmpty(glob($this->cacheDir . '/*.cache.php'));
    }

    protected function tearDown(): void
    {
        foreach (glob($this->cacheDir . '/{*,.*.lock}', GLOB_BRACE) ?: [] as $file) {
            unlink($file);
        }
        if (is_dir($this->cacheDir)) {
            rmdir($this->cacheDir);
        }
        parent::tearDown();
    }
}
