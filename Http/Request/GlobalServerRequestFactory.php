<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Request;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Builds the PSR-7 request of the current PHP request from its globals. It reads them the way apivalk 3
 * did: form fields from $_POST whatever the method, every header from the HTTP_* and CONTENT_* entries of
 * $_SERVER (getallheaders() is not available everywhere), the raw body from php://input.
 */
final class GlobalServerRequestFactory
{
    /** Headers PHP stores without the HTTP_ prefix. */
    private const array CONTENT_HEADER_KEYS = ['CONTENT_TYPE', 'CONTENT_LENGTH', 'CONTENT_MD5'];

    /**
     * @throws \InvalidArgumentException when nyholm cannot represent the request, e.g. a Host port above 65535
     */
    #[\NoDiscard]
    public static function create(): ServerRequestInterface
    {
        $factory = new Psr17Factory();
        $server = $_SERVER;
        $server['REQUEST_METHOD'] ??= HttpMethodEnum::Get->value;

        $requestUri = $server['REQUEST_URI'] ?? null;
        if (\is_string($requestUri)) {
            $server['REQUEST_URI'] = self::originForm($requestUri);
        }

        $request = new ServerRequestCreator($factory, $factory, $factory, $factory)->fromArrays(
            $server,
            self::headers($server),
            $_COOKIE,
            $_GET,
            $_POST,
            $_FILES,
            fopen('php://input', 'r') ?: null
        );

        // nyholm sets Host from the URI and then adds the header a second time; one value is what was sent.
        $host = $server['HTTP_HOST'] ?? null;

        return \is_string($host) ? $request->withHeader('Host', $host) : $request;
    }

    /**
     * Every HTTP_* and CONTENT_* entry, empty and "0" values included (nyholm's own helper drops falsy ones).
     *
     * @param array<array-key, mixed> $server
     *
     * @return array<string, string>
     */
    private static function headers(array $server): array
    {
        $headers = [];

        foreach ($server as $key => $value) {
            if (!\is_string($key) || !\is_scalar($value)) {
                continue;
            }

            if (str_starts_with($key, 'HTTP_')) {
                $headers[self::headerName(substr($key, 5))] = (string)$value;
            } elseif (\in_array($key, self::CONTENT_HEADER_KEYS, true)) {
                $headers[self::headerName($key)] = (string)$value;
            }
        }

        // Apache hands the Authorization header to PHP only through a rewrite rule, which after an internal
        // redirect arrives as REDIRECT_HTTP_AUTHORIZATION (Symfony's ServerBag reads it the same way).
        $redirectedAuthorization = $server['REDIRECT_HTTP_AUTHORIZATION'] ?? null;
        if (!isset($headers['Authorization']) && \is_string($redirectedAuthorization)) {
            $headers['Authorization'] = $redirectedAuthorization;
        }

        return $headers;
    }

    /** X_API_KEY -> X-Api-Key */
    private static function headerName(string $serverKey): string
    {
        return str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', $serverKey))));
    }

    /**
     * An absolute-form request target (RFC 9112 section 3.2.2) reaches REQUEST_URI as the full URL, which nyholm
     * would read as the path. The query is not affected, nyholm takes it from QUERY_STRING.
     */
    private static function originForm(string $requestUri): string
    {
        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $requestUri) !== 1) {
            return $requestUri;
        }

        $path = parse_url($requestUri, PHP_URL_PATH);

        return \is_string($path) && $path !== '' ? $path : '/';
    }
}
