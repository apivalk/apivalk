<?php

declare(strict_types=1);

namespace apivalk\apivalk\Router\RateLimit;

use apivalk\apivalk\Cache\CacheInterface;

class RateLimiter
{
    public function __construct(private readonly CacheInterface $cache)
    {
    }

    #[\NoDiscard]
    public function allow(RateLimitInterface $rateLimit, RateLimitContext $rateLimitContext): RateLimitResult
    {
        $cacheKey = $rateLimit->getKey($rateLimitContext);

        // Atomic, so concurrent requests cannot overwrite each other's count and slip past the limit.
        $cacheItem = $this->cache->increment($cacheKey, $rateLimit->getWindowInSeconds());

        return new RateLimitResult(
            $rateLimit->getName(),
            $rateLimit->getMaxAttempts(),
            $rateLimit->getMaxAttempts() - $cacheItem->getValue(),
            $rateLimit->getWindowInSeconds(),
            $cacheItem->getExpiresAt() instanceof \DateTimeImmutable ? $cacheItem->getExpiresAt()->getTimestamp() : null
        );
    }
}
