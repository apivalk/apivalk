<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Object;

/**
 * Class ContactObject
 *
 * @see https://swagger.io/specification/#contact-object
 *
 * @package apivalk\apivalk\Documentation\OpenAPI\Object
 */
class ContactObject implements ObjectInterface
{
    public function __construct(
        private readonly string $name,
        private readonly string $url,
        private readonly string $email
    ) {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    #[\Override]
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'url' => $this->url,
            'email' => $this->email
        ];
    }
}
