<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Router\RateLimit;

use apivalk\apivalk\Cache\CacheInterface;
use apivalk\apivalk\Cache\CacheItem;
use apivalk\apivalk\Router\RateLimit\IpRateLimit;
use apivalk\apivalk\Router\RateLimit\RateLimitContext;
use apivalk\apivalk\Router\RateLimit\RateLimiter;
use apivalk\apivalk\Router\RateLimit\RateLimitInterface;
use apivalk\apivalk\Security\AuthIdentity\GuestAuthIdentity;
use PHPUnit\Framework\TestCase;

final class RateLimiterTest extends TestCase
{
    public function testTheRequestIsCountedThroughTheAtomicIncrementOfItsWindow(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->expects($this->once())
            ->method('increment')
            ->with('key', 60)
            ->willReturn(new CacheItem('key', 1, 60));
        $cache->expects($this->never())->method('set');

        $result = new RateLimiter($cache)->allow($this->limitOfTen(), $this->createStub(RateLimitContext::class));

        $this->assertSame(9, $result->getRemaining());
    }

    public function testALaterRequestOfTheWindowCountsOn(): void
    {
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('increment')->willReturn(new CacheItem('key', 2, 60));

        $result = new RateLimiter($cache)->allow($this->limitOfTen(), $this->createStub(RateLimitContext::class));

        $this->assertSame(8, $result->getRemaining());
    }

    public function testTheResetIsTheEndOfTheWindowTheCacheKept(): void
    {
        $windowStart = new \DateTimeImmutable('2026-01-04T12:48:54Z');
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('increment')->willReturn(new CacheItem('key', 2, 60, $windowStart));

        $result = new RateLimiter($cache)->allow($this->limitOfTen(), $this->createStub(RateLimitContext::class));

        $this->assertSame($windowStart->getTimestamp() + 60, $result->getResetAt());
    }

    public function testALimitOfThreeAllowsExactlyThreeRequests(): void
    {
        $count = 0;
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('increment')->willReturnCallback(
            static function (string $key, int $ttlInSeconds) use (&$count): CacheItem {
                return new CacheItem($key, ++$count, $ttlInSeconds);
            }
        );
        $rateLimiter = new RateLimiter($cache);
        $rateLimit = new IpRateLimit('probe', 3, 60);
        $context = new RateLimitContext('1.2.3.4', new GuestAuthIdentity([]), '/x', 'GET');

        $results = [];
        for ($request = 1; $request <= 5; $request++) {
            $result = $rateLimiter->allow($rateLimit, $context);
            $results[$request] = [$result->isExceeded(), $result->getRemaining()];
        }

        $this->assertSame(
            [1 => [false, 2], 2 => [false, 1], 3 => [false, 0], 4 => [true, 0], 5 => [true, 0]],
            $results
        );
    }

    private function limitOfTen(): RateLimitInterface
    {
        $rateLimit = $this->createStub(RateLimitInterface::class);
        $rateLimit->method('getKey')->willReturn('key');
        $rateLimit->method('getName')->willReturn('test');
        $rateLimit->method('getMaxAttempts')->willReturn(10);
        $rateLimit->method('getWindowInSeconds')->willReturn(60);

        return $rateLimit;
    }
}
