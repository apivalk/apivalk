<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Object;

/**
 * Class LicenseObject
 *
 * @see     https://swagger.io/specification/#license-object
 *
 * @package apivalk\apivalk\Documentation\OpenAPI\Object
 */
class LicenseObject implements ObjectInterface
{
    public function __construct(
        private readonly string $name,
        private readonly ?string $identifier,
        private readonly ?string $url
    ) {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getIdentifier(): ?string
    {
        return $this->identifier;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    #[\Override]
    public function toArray(): array
    {
        return array_filter(
            [
                'name' => $this->name,
                'identifier' => $this->identifier,
                'url' => $this->url
            ]
        );
    }
}
