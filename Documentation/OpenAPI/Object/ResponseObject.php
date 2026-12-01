<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Object;

/**
 * Class ResponseObject
 *
 * @see     https://swagger.io/specification/#response-object
 *
 * @package apivalk\apivalk\Documentation\OpenAPI\Object
 */
class ResponseObject implements ObjectInterface
{
    public function __construct(
        private readonly int $statusCode,
        private readonly ?MediaTypeObject $content = null,
        private readonly ?string $description = null,
        /** @var array<string, HeaderObject> */
        private readonly array $headers = []
    )
    {
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    /** @return array<string, HeaderObject> */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function getContent(): ?MediaTypeObject
    {
        return $this->content;
    }

    #[\Override]
    /** @return array<int, array<string, mixed>> the response keyed by its status code */
    public function toArray(): array
    {
        $headers = array_map(static fn(HeaderObject $headerObject): array => $headerObject->toArray(), $this->headers);

        $body = array_filter(
            [
                'headers' => $headers,
                'content' => $this->content instanceof MediaTypeObject ? array_filter($this->content->toArray()) : null,
            ]
        );

        $body['description'] = $this->description ?? '';

        return [$this->statusCode => $body];
    }
}
