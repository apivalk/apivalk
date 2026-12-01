<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http;

use Psr\Http\Message\ServerRequestInterface;

/**
 * The id Apivalk gives every request it handles, a UUIDv7 (time-ordered, so log lines sort by it). It is
 * created at the start of Apivalk::handle(), before the global middleware, and travels as a request
 * attribute: the typed request and ApivalkContext hand it out, Apivalk's own log lines carry it, and
 * ApivalkConfiguration::enableTraceIdInResponseHeaders() sends it back to the client.
 *
 * It is always generated, never taken from the client, so nobody can choose the id their request logs under.
 */
final class ApivalkTraceId
{
    public const string ATTRIBUTE = 'apivalk.trace_id';
    public const string LOG_CONTEXT_KEY = 'apivalk_trace_id';

    #[\NoDiscard]
    public static function generate(): string
    {
        // RFC 9562 section 5.7: 48 bit Unix time in milliseconds, version 7, variant 10, the rest random.
        $bytes = substr(pack('J', (int)(microtime(true) * 1000)), 2) . random_bytes(10);
        $bytes[6] = \chr((\ord($bytes[6]) & 0x0F) | 0x70);
        $bytes[8] = \chr((\ord($bytes[8]) & 0x3F) | 0x80);

        $hex = bin2hex($bytes);

        return \sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20)
        );
    }

    /** The id of a request Apivalk::handle() received, also in the global middleware where no ApivalkContext exists. */
    #[\NoDiscard]
    public static function fromRequest(ServerRequestInterface $serverRequest): ?string
    {
        $traceId = $serverRequest->getAttribute(self::ATTRIBUTE);

        return \is_string($traceId) ? $traceId : null;
    }
}
