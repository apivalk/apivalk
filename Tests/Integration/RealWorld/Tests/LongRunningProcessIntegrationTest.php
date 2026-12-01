<?php

declare(strict_types=1);

namespace Tests\Integration\RealWorld\Tests;

use apivalk\apivalk\Cache\CacheItem;
use apivalk\apivalk\Router\AbstractRouter;
use PHPUnit\Framework\TestCase;
use Tests\Integration\RealWorld\Bootstrap\ApiFactory;
use Tests\Integration\RealWorld\Bootstrap\InMemoryCache;
use Tests\Integration\RealWorld\Bootstrap\RequestTrait;

/**
 * A FrankenPHP worker builds Apivalk once and runs every request through the same
 * instance. These tests do the same with two sequential requests and check that nothing of the
 * first one is still visible in the second.
 */
final class LongRunningProcessIntegrationTest extends TestCase
{
    use RequestTrait;

    public function testValidationErrorsDoNotCarryOverToTheNextRequest(): void
    {
        $invalid = $this->makeRequest('GET', '/v1/api/customers', ['status' => 'not_a_status'], [], 'admin-token');
        $this->assertSame(422, $invalid->getStatusCode());


        $valid = $this->makeRequest('GET', '/v1/api/customers', [], [], 'admin-token');
        $this->assertSame(200, $valid->getStatusCode());
    }

    public function testIdentityDoesNotCarryOverToTheNextRequest(): void
    {
        $authenticated = $this->makeRequest('GET', '/v1/api/customers', [], [], 'admin-token');
        $this->assertSame(200, $authenticated->getStatusCode());


        $anonymous = $this->makeRequest('GET', '/v1/api/customers');
        $this->assertSame(401, $anonymous->getStatusCode());
    }

    public function testRequestsDoNotReadTheRouteIndexFromTheCacheAgain(): void
    {
        $cache = new class extends InMemoryCache {
            public int $indexReads = 0;

            #[\Override]
            public function get(string $key): ?CacheItem
            {
                if ($key === AbstractRouter::CACHE_INDEX_KEY) {
                    $this->indexReads++;
                }

                return parent::get($key);
            }
        };
        $this->apivalk = ApiFactory::create($cache);
        $readsWhileBooting = $cache->indexReads;

        $this->makeRequest('GET', '/v1/api/customers', [], [], 'admin-token');
        $this->makeRequest('GET', '/v1/api/customers', [], [], 'admin-token');

        // Booting already resolves every route for the security scheme check, so the memo is warm.
        $this->assertSame(0, $cache->indexReads - $readsWhileBooting);
    }
}
