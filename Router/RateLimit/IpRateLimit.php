<?php

declare(strict_types=1);

namespace apivalk\apivalk\Router\RateLimit;

class IpRateLimit implements RateLimitInterface
{
    public function __construct(
        private readonly string $name,
        private readonly int $maxAttempts,
        private readonly int $windowInSeconds
    ) {
    }

    #[\Override]
    public function getName(): string
    {
        return $this->name;
    }

    #[\Override]
    public function getMaxAttempts(): int
    {
        return $this->maxAttempts;
    }

    #[\Override]
    public function getWindowInSeconds(): int
    {
        return $this->windowInSeconds;
    }

    #[\Override]
    public function getKey(RateLimitContext $rateLimitContext): string
    {
        return \sprintf('rateLimit:%s:%s', $this->name, $rateLimitContext->getIp());
    }
}
