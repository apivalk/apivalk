<?php

declare(strict_types=1);

namespace apivalk\apivalk\Cache;

class CacheItem
{
    private readonly \DateTimeImmutable $createdAt;

    /**
     * @param \DateTimeInterface|null $createdAt if you set createdAt, it will be used instead of the current time.
     *                                          Make sure it uses UTC as timezone
     */
    public function __construct(
        private readonly string $key,
        private mixed $value,
        private readonly ?int $ttl = null,
        ?\DateTimeInterface $createdAt = null
    ) {
        $this->createdAt = $createdAt instanceof \DateTimeInterface
            ? \DateTimeImmutable::createFromInterface($createdAt)
            : new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getExpiresAt(): ?\DateTimeImmutable
    {
        if ($this->ttl === null) {
            return null;
        }

        return $this->createdAt->modify(\sprintf('+%d seconds', $this->ttl));
    }

    public function getTtl(): ?int
    {
        return $this->ttl;
    }

    /**
     * @return mixed
     */
    public function getValue()
    {
        return $this->value;
    }

    /**
     * @param mixed $value
     */
    public function setValue($value): void
    {
        $this->value = $value;
    }

    public static function byJson(string $json): ?self
    {
        $array = json_decode($json, true);

        if (!\is_array($array)
            || !\array_key_exists('key', $array)
            || !\array_key_exists('ttl', $array)
            || !\array_key_exists('value', $array)
            || !\array_key_exists('createdAt', $array)) {
            return null;
        }

        /** @var array{key: string, ttl: int|null, value: mixed, createdAt: string} $array */

        $createdAt = \DateTimeImmutable::createFromFormat(
            CacheInterface::CREATED_AT_FORMAT,
            $array['createdAt'],
            new \DateTimeZone('UTC')
        );

        // Falling back to "now" would make a corrupt item look fresh on every read, so it would never expire.
        if ($createdAt === false) {
            return null;
        }

        return new self($array['key'], $array['value'], $array['ttl'], $createdAt);
    }

    public function toJson(): string
    {
        return json_encode(
            [
                'key' => $this->key,
                'ttl' => $this->ttl,
                'value' => $this->value,
                'createdAt' => $this->createdAt->format(CacheInterface::CREATED_AT_FORMAT),
            ],
            JSON_THROW_ON_ERROR
        );
    }
}
