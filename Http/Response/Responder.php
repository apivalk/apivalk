<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Response;

use apivalk\apivalk\Http\Response\Pagination\PaginationResponseInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Turns the typed response a controller or middleware returns into the PSR-7 response that leaves the
 * application: JSON for every response except file downloads, which keep their stream and their own headers.
 */
final readonly class Responder
{
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
        private StreamFactoryInterface $streamFactory
    ) {
    }

    #[\NoDiscard]
    public function respond(AbstractApivalkResponse $response): ResponseInterface
    {
        if ($response instanceof FileApivalkResponse) {
            return $this->withHeaders($response->getHeaders(), $response->getStatusCode())
                ->withBody($this->streamFactory->createStreamFromResource($response->getStream()));
        }

        // RFC 9110 sections 15.3.5 and 15.4.5: a 204 or 304 has no content, so nothing to declare either.
        if (\in_array($response->getStatusCode(), [204, 304], true)) {
            return $this->withHeaders($response->getHeaders(), $response->getStatusCode());
        }

        $body = $this->formatDateTimes($response->toArray());

        $paginationResponse = $response->getPaginationResponse();
        if ($paginationResponse instanceof PaginationResponseInterface) {
            $body['pagination'] = $paginationResponse->toArray();
        }

        $headers = $response->getHeaders();
        $headers['Content-Type'] = 'application/json';

        return $this->withHeaders($headers, $response->getStatusCode())
            ->withBody($this->streamFactory->createStream(
                // Error bodies echo client input such as a sort field name; invalid UTF-8 in it must not turn
                // the 422 into a 500.
                json_encode($body, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)
            ));
    }

    /**
     * json_encode() would turn a \DateTimeInterface into {"date", "timezone_type", "timezone"}, or into whatever a
     * JsonSerializable date such as Carbon picks. RFC 3339 with the value's own offset matches the documented
     * DateTimeProperty format; strings are left as they are.
     *
     * @param array<array-key, mixed> $values
     *
     * @return array<array-key, mixed>
     */
    private function formatDateTimes(array $values): array
    {
        return array_map(
            fn(mixed $value): mixed => match (true) {
                $value instanceof \DateTimeInterface => $value->format(\DateTimeInterface::RFC3339),
                \is_array($value) => $this->formatDateTimes($value),
                default => $value,
            },
            $values
        );
    }

    /**
     * Values are sent the way header() printed them before 4.0: true becomes "1", false an empty string.
     *
     * @param array<string, string|bool|float|int> $headers
     */
    private function withHeaders(array $headers, int $statusCode): ResponseInterface
    {
        $response = $this->responseFactory->createResponse($statusCode);

        foreach ($headers as $name => $value) {
            $response = $response->withHeader($name, \sprintf('%s', $value));
        }

        return $response;
    }
}
