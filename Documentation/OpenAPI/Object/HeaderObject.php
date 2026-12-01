<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Object;

/**
 * Class HeaderObject
 *
 * @see     https://swagger.io/specification/#header-object
 *
 * @package apivalk\apivalk\Documentation\OpenAPI\Object
 */
class HeaderObject implements ObjectInterface
{
    /**
     * @param array<string, mixed>|null $schema
     */
    public function __construct(
        private readonly ?string $description,
        private readonly bool $required = false,
        private readonly ?array $schema = null
    ) {
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function isRequired(): bool
    {
        return $this->required;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getSchema(): ?array
    {
        return $this->schema;
    }

    #[\Override]
    public function toArray(): array
    {
        $array = [
            'description' => $this->description,
            'required' => $this->required,
        ];

        if ($this->schema !== null) {
            $array['schema'] = $this->schema;
        }

        return $array;
    }
}
