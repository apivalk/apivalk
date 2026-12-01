<?php

declare(strict_types=1);

namespace Tests\Integration\RealWorld\Bootstrap;

use apivalk\apivalk\Apivalk;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;
use Psr\Http\Message\ResponseInterface;

/**
 * Sends PSR-7 requests through Apivalk::handle() and returns what leaves the application, so the tests see
 * the serialized JSON and the headers a client gets.
 */
trait RequestTrait
{
    private Apivalk $apivalk;

    protected function setUp(): void
    {
        parent::setUp();
        $this->apivalk = ApiFactory::create(new InMemoryCache());
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body  form fields, as a form post delivers them
     * @param array<string, mixed> $files uploaded files in $_FILES shape, for multipart requests
     */
    protected function makeRequest(
        string $method,
        string $path,
        array $query = [],
        array $body = [],
        ?string $token = null,
        string $ip = '127.0.0.1',
        array $files = []
    ): ResponseInterface {
        return $this->send($method, $path, $query, $body, $token, $ip, $files, null, []);
    }

    /**
     * Sends $json as the raw request body, the way a JSON client does.
     *
     * @param array<string, mixed>|string $json an array is encoded, a string is sent as it is
     */
    protected function makeJsonRequest(
        string $method,
        string $path,
        array|string $json,
        ?string $token = null,
        ?string $contentType = 'application/json'
    ): ResponseInterface {
        $headers = $contentType === null ? [] : ['Content-Type' => $contentType];
        $rawBody = \is_string($json) ? $json : json_encode($json, JSON_THROW_ON_ERROR);

        return $this->send($method, $path, [], null, $token, '127.0.0.1', [], $rawBody, $headers);
    }

    /** @return array<array-key, mixed> */
    private function json(ResponseInterface $response): array
    {
        $decoded = json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }

    /**
     * @param array<string, mixed>      $query
     * @param array<string, mixed>|null $parsedBody
     * @param array<string, mixed>      $files
     * @param array<string, string>     $headers
     */
    private function send(
        string $method,
        string $path,
        array $query,
        ?array $parsedBody,
        ?string $token,
        string $ip,
        array $files,
        ?string $rawBody,
        array $headers
    ): ResponseInterface {
        $factory = new Psr17Factory();
        $server = [
            'SERVER_PROTOCOL' => 'HTTP/1.1',
            'REQUEST_METHOD' => strtoupper($method),
            'REQUEST_URI' => $path . ($query !== [] ? '?' . http_build_query($query) : ''),
            'REMOTE_ADDR' => $ip,
        ];

        if ($token !== null) {
            $headers['Authorization'] = 'Bearer ' . $token;
        }

        $serverRequest = new ServerRequestCreator($factory, $factory, $factory, $factory)->fromArrays(
            $server,
            $headers,
            [],
            $query,
            $parsedBody,
            $files,
            $rawBody === null ? null : $factory->createStream($rawBody)
        );

        return $this->apivalk->handle($serverRequest);
    }
}
