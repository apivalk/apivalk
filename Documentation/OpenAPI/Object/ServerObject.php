<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Object;

/**
 * Class ServerObject
 *
 * @see     https://swagger.io/specification/#server-object
 *
 * @package apivalk\apivalk\Documentation\OpenAPI\Object
 */
class ServerObject implements ObjectInterface
{
    public function __construct(private readonly string $url, private readonly ?string $description = null)
    {
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    #[\Override]
    public function toArray(): array
    {
        return [
            'url' => $this->url,
            'description' => $this->description
        ];
    }
}
