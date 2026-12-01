<?php

declare(strict_types=1);

namespace apivalk\apivalk\Security\Authenticator;

use apivalk\apivalk\Cache\CacheInterface;
use apivalk\apivalk\Cache\CacheItem;
use apivalk\apivalk\Security\AuthIdentity\AbstractAuthIdentity;
use apivalk\apivalk\Security\AuthIdentity\JwtAuthIdentity;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class JwtAuthenticator implements AuthenticatorInterface
{
    private const int JWKS_TTL_SECONDS = 3600;
    private const int UNKNOWN_KEY_REFETCH_INTERVAL_SECONDS = 60;

    /** @var array<string, Key>|null */
    private ?array $keys = null;
    private int $keysExpireAt = 0;
    private int $keysFetchedAt = 0;
    private int $lastRefetchAttemptAt = 0;
    private readonly LoggerInterface $logger;

    /**
     * @param string              $jwkSetUrl The URL to the JWK Set (e.g. https://example.com/.well-known/jwks.json)
     * @param string              $issuer    Expected issuer (iss claim); an empty string disables the check
     * @param string              $audience  Expected audience (aud claim); an empty string disables the check
     * @param LoggerInterface|null $logger   Receives JWKS download and parse failures; invalid tokens are not logged
     */
    public function __construct(
        private readonly string $jwkSetUrl,
        private readonly ?CacheInterface $cache,
        private readonly string $issuer,
        private readonly string $audience,
        ?LoggerInterface $logger = null
    ) {
        $this->logger = $logger ?? new NullLogger();
    }

    #[\Override]
    public function authenticate(string $token): ?AbstractAuthIdentity
    {
        try {
            $keys = $this->getJwksKeys();
            $keyId = $this->readKeyId($token);

            // A key the identity provider rotated in shows up before the cached set expires.
            if ($keyId !== null && !isset($keys[$keyId]) && $this->mayRefetchForUnknownKey()) {
                $keys = $this->fetchJwksKeys();
            }
        } catch (\Throwable $throwable) {
            // Every bearer request fails while the key set is unavailable, so this is worth an alert.
            $this->logger->warning(
                \sprintf('JWKS from %s could not be loaded: %s', $this->jwkSetUrl, $throwable->getMessage()),
                ['exception' => $throwable]
            );

            return null;
        }

        try {
            $payload = (array)JWT::decode($token, $keys);

            if ($this->issuer !== ''
                && (!isset($payload['iss']) || (string)$payload['iss'] !== $this->issuer)
            ) {
                return null;
            }

            $audiences = $this->parseAudiences($payload['aud'] ?? null);

            if ($this->audience !== '' && !\in_array($this->audience, $audiences, true)) {
                return null;
            }

            $scopes = $this->parseScopes($payload['scope'] ?? $payload['scp'] ?? null);
            $permissions = $this->extractPermissions($payload) ?? [];

            return new JwtAuthIdentity(
                isset($payload['username']) ? (string)$payload['username'] : null,
                isset($payload['email']) ? (string)$payload['email'] : null,
                isset($payload['sub']) ? (string)$payload['sub'] : null,
                $scopes,
                $permissions,
                $audiences
            );
        } catch (\Throwable) {
            // An invalid, expired or foreign token is an expected outcome; the client gets a 401.
            return null;
        }
    }

    /**
     * A single-valued aud claim is a plain string, a multi-valued one an array (RFC 7519 section 4.1.3).
     *
     * @param mixed $audClaim
     *
     * @return string[]
     */
    private function parseAudiences($audClaim): array
    {
        if (\is_string($audClaim)) {
            $audClaim = [$audClaim];
        }

        if (!\is_array($audClaim)) {
            return [];
        }

        return $this->normalizeStringArray($audClaim, false);
    }

    /**
     * @param mixed $scopeClaim
     *
     * @return string[]
     */
    private function parseScopes($scopeClaim): array
    {
        if (\is_array($scopeClaim)) {
            return $this->normalizeStringArray($scopeClaim, true);
        }

        if (\is_string($scopeClaim)) {
            $parts = preg_split('/\s+/', trim($scopeClaim)) ?: [];

            return $this->normalizeStringArray($parts, false);
        }

        return [];
    }

    /**
     * Accepts:
     *
     * In general values: [test, test2] or "test test2"
     *
     * - permissions: array|string
     * - permission: array|string
     * - roles: array|string
     * - role: array|string
     *
     * @param array<string, mixed> $payload
     *
     * @return string[]|null
     */
    private function extractPermissions(array $payload): ?array
    {
        $candidates = [
            $payload['permissions'] ?? null,
            $payload['permission'] ?? null,
            $payload['roles'] ?? null,
            $payload['role'] ?? null,
        ];

        $out = [];

        foreach ($candidates as $candidate) {
            if ($candidate === null) {
                continue;
            }

            if (\is_string($candidate)) {
                $parts = preg_split('/\s+/', trim($candidate)) ?: [];
                foreach ($parts as $p) {
                    $p = trim($p);
                    if ($p !== '') {
                        $out[] = $p;
                    }
                }
                continue;
            }

            if (\is_array($candidate)) {
                foreach ($candidate as $value) {
                    $value = trim((string)$value);
                    if ($value === '') {
                        continue;
                    }

                    $parts = preg_split('/\s+/', $value) ?: [];
                    foreach ($parts as $p) {
                        $p = trim($p);
                        if ($p !== '') {
                            $out[] = $p;
                        }
                    }
                }
            }
        }

        $out = array_values(array_unique($out));

        return $out === [] ? null : $out;
    }

    /**
     * @param array<int, mixed> $values
     * @param bool              $splitWhitespaceInItems If true, split each item by whitespace too
     *
     * @return string[]
     */
    private function normalizeStringArray(array $values, bool $splitWhitespaceInItems): array
    {
        $out = [];

        foreach ($values as $value) {
            $value = trim((string)$value);
            if ($value === '') {
                continue;
            }

            if ($splitWhitespaceInItems) {
                $parts = preg_split('/\s+/', $value) ?: [];
                foreach ($parts as $p) {
                    $p = trim($p);
                    if ($p !== '') {
                        $out[] = $p;
                    }
                }
                continue;
            }

            $out[] = $value;
        }

        return array_values(array_unique($out));
    }

    /**
     * @return array<string, Key>
     */
    private function getJwksKeys(): array
    {
        // Long-running workers keep this object alive, so the memo has to expire like the cache entry.
        if ($this->keys !== null && time() < $this->keysExpireAt) {
            return $this->keys;
        }

        if ($this->cache instanceof CacheInterface) {
            $cachedItem = $this->cache->get($this->cacheKey());

            if ($cachedItem instanceof CacheItem) {
                $this->keys = JWK::parseKeySet($cachedItem->getValue());
                $this->keysFetchedAt = $cachedItem->getCreatedAt()->getTimestamp();
                $this->keysExpireAt = $cachedItem->getExpiresAt()?->getTimestamp()
                    ?? time() + self::JWKS_TTL_SECONDS;

                return $this->keys;
            }
        }

        return $this->fetchJwksKeys();
    }

    /**
     * @return array<string, Key>
     */
    private function fetchJwksKeys(): array
    {
        $jwksJson = $this->httpGet($this->jwkSetUrl);
        $jwks = json_decode($jwksJson, true);

        if (!\is_array($jwks) || !isset($jwks['keys']) || !\is_array($jwks['keys'])) {
            throw new \RuntimeException(\sprintf('Invalid JWKS response from %s', $this->jwkSetUrl));
        }

        $this->keys = JWK::parseKeySet($jwks);
        $this->keysFetchedAt = time();
        $this->keysExpireAt = time() + self::JWKS_TTL_SECONDS;

        if ($this->cache instanceof CacheInterface) {
            $this->cache->set(new CacheItem($this->cacheKey(), $jwks, self::JWKS_TTL_SECONDS));
        }

        return $this->keys;
    }

    /**
     * Tokens with made-up key ids must not turn every request into a JWKS download. The age of the key set is
     * read from the cache entry, so the limit holds across processes (one authenticator per request under FPM).
     */
    private function mayRefetchForUnknownKey(): bool
    {
        if (time() - $this->keysFetchedAt < self::UNKNOWN_KEY_REFETCH_INTERVAL_SECONDS
            || time() - $this->lastRefetchAttemptAt < self::UNKNOWN_KEY_REFETCH_INTERVAL_SECONDS
        ) {
            return false;
        }

        // The attempt counts, not the success: while the identity provider is down, a failing download must
        // not be retried on every request. The counter carries that across processes, and being atomic, only
        // the first of a burst of concurrent requests gets 1 and downloads.
        if ($this->cache instanceof CacheInterface) {
            $attempts = $this->cache->increment(
                $this->refetchMarkerKey(),
                self::UNKNOWN_KEY_REFETCH_INTERVAL_SECONDS
            );

            if ($attempts->getValue() !== 1) {
                return false;
            }
        }

        $this->lastRefetchAttemptAt = time();

        return true;
    }

    private function readKeyId(string $token): ?string
    {
        $encodedHeader = strstr($token, '.', true);
        if ($encodedHeader === false) {
            return null;
        }

        $header = json_decode(JWT::urlsafeB64Decode($encodedHeader), true);

        return \is_array($header) && \is_string($header['kid'] ?? null) ? $header['kid'] : null;
    }

    private function refetchMarkerKey(): string
    {
        return $this->cacheKey() . '.refetch';
    }

    private function cacheKey(): string
    {
        return \sprintf('jwks_%s', md5($this->jwkSetUrl));
    }

    private function httpGet(string $url): string
    {
        $context = stream_context_create(
            [
                'http' => [
                    'timeout' => 5,
                    'ignore_errors' => true,
                ],
            ]
        );

        $body = file_get_contents($url, false, $context);

        if ($body === false || $body === '') {
            throw new \RuntimeException(\sprintf('Could not fetch JWKS from %s', $url));
        }

        return $body;
    }
}
