<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Object;

/**
 * Class TagObject
 *
 * @see     https://swagger.io/specification/#tag-object
 *
 * @package apivalk\apivalk\Documentation\OpenAPI\Object
 */
class TagObject implements ObjectInterface
{
    public function __construct(private readonly string $name, private readonly ?string $description = null)
    {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    #[\Override]
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description
        ];
    }
}
