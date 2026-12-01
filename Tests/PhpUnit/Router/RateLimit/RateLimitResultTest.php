<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Router\RateLimit;

use apivalk\apivalk\Router\RateLimit\RateLimitResult;
use PHPUnit\Framework\TestCase;

final class RateLimitResultTest extends TestCase
{
    public function testGetters(): void
    {
        $result = new RateLimitResult('test', 100, 99, 60, 1234567890);

        $this->assertSame('test', $result->getName());
        $this->assertSame(100, $result->getLimit());
        $this->assertSame(99, $result->getRemaining());
        $this->assertSame(60, $result->getWindowSeconds());
        $this->assertSame(1234567890, $result->getResetAt());
    }

    public function testToHeaderArray(): void
    {
        $result = new RateLimitResult('test', 100, 99, 60, 1234567890);
        $headers = $result->toHeaderArray();

        $this->assertEquals(100, $headers['X-RateLimit-Limit']);
        $this->assertEquals(99, $headers['X-RateLimit-Remaining']);
        $this->assertEquals(1234567890, $headers['X-RateLimit-Reset']);
        $this->assertArrayNotHasKey('Retry-After', $headers);
    }

    /** RFC 9110 section 10.2.3: Retry-After is a number of seconds or an HTTP date, never a timestamp. */
    public function testRetryAfterIsTheNumberOfSecondsUntilTheReset(): void
    {
        $resetAt = time() + 30;
        $headers = new RateLimitResult('test', 100, -1, 60, $resetAt)->toHeaderArray();

        $this->assertSame(0, $headers['X-RateLimit-Remaining']);
        $this->assertSame($resetAt, $headers['X-RateLimit-Reset']);
        $this->assertGreaterThanOrEqual(29, $headers['Retry-After']);
        $this->assertLessThanOrEqual(30, $headers['Retry-After']);
    }

    public function testRetryAfterIsNeverNegative(): void
    {
        $headers = new RateLimitResult('test', 100, -1, 60, time() - 5)->toHeaderArray();

        $this->assertSame(0, $headers['Retry-After']);
    }

    public function testTheRequestThatReachesTheLimitIsStillAllowed(): void
    {
        $result = new RateLimitResult('test', 100, 0, 60, time() + 30);

        $this->assertFalse($result->isExceeded());
        $this->assertArrayNotHasKey('Retry-After', $result->toHeaderArray());
    }

    public function testRemainingIsNeverNegative(): void
    {
        $result = new RateLimitResult('test', 100, -3, 60, time() + 30);

        $this->assertTrue($result->isExceeded());
        $this->assertSame(0, $result->getRemaining());
        $this->assertSame(0, $result->toHeaderArray()['X-RateLimit-Remaining']);
    }

    public function testToHeaderArrayLeavesOutResetHeadersWhenTheResetTimeIsUnknown(): void
    {
        $headers = new RateLimitResult('test', 100, 0, 60, null)->toHeaderArray();

        $this->assertSame(['X-RateLimit-Limit' => 100, 'X-RateLimit-Remaining' => 0], $headers);
    }
}
