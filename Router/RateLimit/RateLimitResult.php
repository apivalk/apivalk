<?php

declare(strict_types=1);

namespace apivalk\apivalk\Router\RateLimit;

class RateLimitResult
{
    public function __construct(
        private readonly string $name,
        private readonly int $limit,
        private readonly int $remaining,
        private readonly int $windowSeconds,
        private readonly ?int $resetAt
    ) {
    }

    public function getLimit(): int
    {
        return $this->limit;
    }

    /** Requests left in the window, 0 once the limit is reached or exceeded. */
    public function getRemaining(): int
    {
        return max(0, $this->remaining);
    }

    /**
     * Whether this request went past the limit. The request that reaches the limit is still allowed, so a limit
     * of N lets N requests through per window.
     */
    public function isExceeded(): bool
    {
        return $this->remaining < 0;
    }

    public function getResetAt(): ?int
    {
        return $this->resetAt;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getWindowSeconds(): int
    {
        return $this->windowSeconds;
    }

    /**
     * @return array{X-RateLimit-Limit: int, X-RateLimit-Remaining: int, X-RateLimit-Reset?: int, Retry-After?: int}
     */
    public function toHeaderArray(): array
    {
        $array = [
            'X-RateLimit-Limit' => $this->limit,
            'X-RateLimit-Remaining' => $this->getRemaining(),
        ];

        // Without a known reset time the headers would go out empty, which clients misread as 0.
        if ($this->resetAt !== null) {
            $array['X-RateLimit-Reset'] = $this->resetAt;

            if ($this->isExceeded()) {
                // RFC 9110 section 10.2.3: a delay in seconds, not a point in time.
                $array['Retry-After'] = max(0, $this->resetAt - time());
            }
        }

        return $array;
    }
}
