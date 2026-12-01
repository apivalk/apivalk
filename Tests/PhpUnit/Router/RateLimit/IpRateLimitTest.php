<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Router\RateLimit;

use apivalk\apivalk\Router\RateLimit\IpRateLimit;
use apivalk\apivalk\Router\RateLimit\RateLimitContext;
use PHPUnit\Framework\TestCase;

final class IpRateLimitTest extends TestCase
{
    public function testGetters(): void
    {
        $rateLimit = new IpRateLimit('test', 10, 60);

        $this->assertSame('test', $rateLimit->getName());
        $this->assertSame(10, $rateLimit->getMaxAttempts());
        $this->assertSame(60, $rateLimit->getWindowInSeconds());
    }

    public function testGetKey(): void
    {
        $rateLimit = new IpRateLimit('test', 10, 60);
        $context = $this->createStub(RateLimitContext::class);
        $context->method('getIp')->willReturn('1.1.1.1');

        $this->assertSame('rateLimit:test:1.1.1.1', $rateLimit->getKey($context));
    }
}
