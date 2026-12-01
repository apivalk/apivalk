<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Object;

/**
 * Class MediaTypeObject
 *
 * @see     https://swagger.io/specification/#media-type-object
 *
 * @package apivalk\apivalk\Documentation\OpenAPI\Object
 */
class MediaTypeObject implements ObjectInterface
{
    public function __construct(
        private readonly SchemaObject $schema,
        private readonly string $mediaType = 'application/json'
    ) {
    }

    public function getSchema(): SchemaObject
    {
        return $this->schema;
    }

    public function getMediaType(): string
    {
        return $this->mediaType;
    }

    #[\Override]
    public function toArray(): array
    {
        return [
            $this->mediaType => [
                // Only null is dropped: a plain array_filter would also swallow
                // `additionalProperties: false` and any `0` default.
                'schema' => array_filter(
                    $this->schema->toArray(),
                    static fn($value): bool => $value !== null
                ),
            ]
        ];
    }
}
