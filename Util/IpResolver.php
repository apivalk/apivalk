<?php

declare(strict_types=1);

namespace apivalk\apivalk\Util;

use Psr\Http\Message\ServerRequestInterface;

/**
 * Finds the client's IP address, the key of IP based rate limits.
 *
 * Without trusted proxies it behaves like apivalk 3: the first public address in CF-Connecting-IP,
 * X-Forwarded-For, X-Real-IP, Client-IP or Forwarded wins, otherwise REMOTE_ADDR. Any client can send those
 * headers, so the address is only as reliable as the network in front of the application.
 *
 * With trusted proxies (addresses or CIDR ranges) only a request whose REMOTE_ADDR is one of them may name
 * another client: X-Forwarded-For is read from right to left, skipping trusted proxies, and the first
 * address that is not one of them is the client. Private addresses count as clients in this mode.
 *
 * Addresses are compared and returned in plain form: an IPv4-mapped IPv6 address (::ffff:10.0.0.1, what a
 * dual-stack listener reports) as IPv4, and a port some load balancers append to X-Forwarded-For entries
 * (203.0.113.9:5678, [2001:db8::1]:443) is dropped.
 */
final readonly class IpResolver
{
    /**
     * @param list<string> $trustedProxies IPv4/IPv6 addresses or CIDR ranges, e.g. 10.0.0.0/8
     *
     * @throws \InvalidArgumentException for an entry that is neither
     */
    public function __construct(private array $trustedProxies = [])
    {
        foreach ($this->trustedProxies as $trustedProxy) {
            if (!$this->isValidRange($trustedProxy)) {
                throw new \InvalidArgumentException(
                    \sprintf('Trusted proxy "%s" is not an IP address or CIDR range', $trustedProxy)
                );
            }
        }
    }

    #[\NoDiscard]
    public function resolve(ServerRequestInterface $serverRequest): ?string
    {
        return $this->trustedProxies === []
            ? $this->resolveFromAnyHeader($serverRequest)
            : $this->resolveBehindTrustedProxies($serverRequest);
    }

    private function resolveBehindTrustedProxies(ServerRequestInterface $serverRequest): ?string
    {
        $remoteAddress = $this->remoteAddress($serverRequest);
        if ($remoteAddress === null || !$this->isTrusted($remoteAddress)) {
            return $remoteAddress;
        }

        $forwardedFor = array_map(
            $this->plainAddress(...),
            explode(',', $serverRequest->getHeaderLine('X-Forwarded-For'))
        );
        $forwardedFor = array_values(array_filter($forwardedFor, static fn(string $ip): bool => $ip !== ''));

        foreach (array_reverse($forwardedFor) as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
                // Our proxies append valid addresses; anything else came from the client.
                return null;
            }

            if (!$this->isTrusted($ip)) {
                return $ip;
            }
        }

        // Every hop is a trusted proxy, so the request started inside the trusted network.
        return $forwardedFor[0] ?? $remoteAddress;
    }

    private function isTrusted(string $ip): bool
    {
        return array_any($this->trustedProxies, static fn(string $range): bool => self::isInRange($ip, $range));
    }

    private function resolveFromAnyHeader(ServerRequestInterface $serverRequest): ?string
    {
        $cloudflareIp = trim($serverRequest->getHeaderLine('CF-Connecting-IP'));
        if ($cloudflareIp !== '' && $this->isValidPublicIp($cloudflareIp)) {
            return $cloudflareIp;
        }

        foreach (['X-Forwarded-For', 'X-Real-IP', 'Client-IP', 'Forwarded'] as $header) {
            $headerValue = $serverRequest->getHeaderLine($header);
            if ($headerValue === '') {
                continue;
            }

            foreach ($this->extractIps($headerValue) as $ip) {
                if ($this->isValidPublicIp($ip)) {
                    return $ip;
                }
            }
        }

        $remoteAddress = $this->remoteAddress($serverRequest);

        return $remoteAddress !== null && $this->isValidPublicIp($remoteAddress) ? $remoteAddress : null;
    }

    private function remoteAddress(ServerRequestInterface $serverRequest): ?string
    {
        $remoteAddress = $serverRequest->getServerParams()['REMOTE_ADDR'] ?? null;

        return \is_string($remoteAddress) && trim($remoteAddress) !== '' ? $this->plainAddress($remoteAddress) : null;
    }

    private function plainAddress(string $address): string
    {
        $address = trim($address);

        if (preg_match('/^\[([^\]]+)\](?::\d+)?$/', $address, $matches) === 1) {
            $address = $matches[1];
        } elseif (preg_match('/^(\d{1,3}(?:\.\d{1,3}){3}):\d+$/', $address, $matches) === 1) {
            $address = $matches[1];
        }

        $mappedIpv4 = stripos($address, '::ffff:') === 0 ? substr($address, 7) : null;
        if ($mappedIpv4 !== null && filter_var($mappedIpv4, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return $mappedIpv4;
        }

        return $address;
    }

    /** @return string[] */
    private function extractIps(string $value): array
    {
        if (str_contains($value, 'for=')) {
            preg_match_all('/for="?([^;,"\s]+)"?/i', $value, $matches);

            return $matches[1];
        }

        return array_map(trim(...), explode(',', $value));
    }

    private function isValidPublicIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    private function isValidRange(string $range): bool
    {
        $parts = explode('/', $range, 2);
        $address = $parts[0];
        $prefix = $parts[1] ?? null;
        $packedAddress = @inet_pton($address);

        if ($packedAddress === false) {
            return false;
        }

        if ($prefix === null) {
            return true;
        }

        return ctype_digit($prefix) && (int)$prefix <= \strlen($packedAddress) * 8;
    }

    private static function isInRange(string $ip, string $range): bool
    {
        $parts = explode('/', $range, 2);
        $address = $parts[0];
        $prefix = $parts[1] ?? null;
        $packedIp = @inet_pton($ip);
        $packedRange = @inet_pton($address);

        // Different lengths are different families, IPv4 never lies inside an IPv6 range.
        if ($packedIp === false || $packedRange === false || \strlen($packedIp) !== \strlen($packedRange)) {
            return false;
        }

        $bits = $prefix === null ? \strlen($packedIp) * 8 : (int)$prefix;
        $fullBytes = intdiv($bits, 8);

        if (strncmp($packedIp, $packedRange, $fullBytes) !== 0) {
            return false;
        }

        $remainingBits = $bits % 8;
        if ($remainingBits === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $remainingBits)) & 0xFF;

        return (\ord($packedIp[$fullBytes]) & $mask) === (\ord($packedRange[$fullBytes]) & $mask);
    }
}
