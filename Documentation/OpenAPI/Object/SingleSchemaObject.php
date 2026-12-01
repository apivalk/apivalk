<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Object;

/**
 * Class SingleSchemaObject used for operation parameters
 *
 * @see     https://swagger.io/specification/#schema-object - Based on Simple Model
 *
 * @package apivalk\apivalk\Documentation\OpenAPI\Object
 */
class SingleSchemaObject implements ObjectInterface
{
    public function __construct(
        private readonly string $propertyName,
        private readonly string $type,
        private readonly bool $required = true
    ) {
    }

    public function getPropertyName(): string
    {
        return $this->propertyName;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function isRequired(): bool
    {
        return $this->required;
    }

    #[\Override]
    public function toArray(): array
    {
        $requiredPropertyNames = [];
        if ($this->required) {
            $requiredPropertyNames[] = $this->propertyName;
        }

        return array_filter([
            'type' => $this->type,
            'required' => $requiredPropertyNames,
        ]);
    }
}
