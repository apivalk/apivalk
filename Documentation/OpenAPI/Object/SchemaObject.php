<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Object;

use apivalk\apivalk\Documentation\Property\AbstractProperty;
use apivalk\apivalk\Http\Response\Pagination\CursorPaginationResponse;
use apivalk\apivalk\Http\Response\Pagination\OffsetPaginationResponse;
use apivalk\apivalk\Http\Response\Pagination\PagePaginationResponse;
use apivalk\apivalk\Router\Route\Pagination\Pagination;
use apivalk\apivalk\Router\Route\Pagination\PaginationTypeEnum;

/**
 * Class SchemaObject
 *
 * @see     https://swagger.io/specification/#schema-object - Based on Simple Model
 *
 * @package apivalk\apivalk\Documentation\OpenAPI\Object
 */
class SchemaObject implements ObjectInterface
{
    /** @var array<string, mixed>|null */
    private ?array $rawSchema = null;

    /**
     * A schema the generator assembles itself rather than deriving from properties, used
     * for the operator maps of the QUERY filter body.
     *
     * @param array<string, mixed> $schema
     */
    public static function raw(array $schema): self
    {
        $instance = new self('object', false);
        $instance->rawSchema = $schema;

        return $instance;
    }

    public function __construct(
        private readonly string $type,
        private readonly bool $required = true,
        /** @var AbstractProperty[] */
        private readonly array $properties = [],
        private readonly ?Pagination $pagination = null
    )
    {
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function isRequired(): bool
    {
        return $this->required;
    }

    /** @return AbstractProperty[] */
    public function getProperties(): array
    {
        return $this->properties;
    }

    public function getPagination(): ?Pagination
    {
        return $this->pagination;
    }

    #[\Override]
    public function toArray(): array
    {
        if ($this->rawSchema !== null) {
            return $this->rawSchema;
        }

        $requiredPropertyNames = [];
        $properties = [];
        foreach ($this->properties as $property) {
            $properties[$property->getPropertyName()] = $property->getDocumentationArray();

            if ($property->isRequired()) {
                $requiredPropertyNames[] = $property->getPropertyName();
            }
        }

        $pagination = $this->getPagination();
        if ($pagination instanceof Pagination) {
            $paginationProperties = [];

            switch ($pagination->getType()) {
                case PaginationTypeEnum::Page:
                    $paginationProperties = PagePaginationResponse::getResponseDocumentationProperties();
                    break;
                case PaginationTypeEnum::Offset:
                    $paginationProperties = OffsetPaginationResponse::getResponseDocumentationProperties();
                    break;
                case PaginationTypeEnum::Cursor:
                    $paginationProperties = CursorPaginationResponse::getResponseDocumentationProperties();
                    break;
            }

            $paginationPropertiesArray = [];

            foreach ($paginationProperties as $paginationProperty) {
                $paginationPropertiesArray[$paginationProperty->getPropertyName()] =
                    $paginationProperty->getDocumentationArray();
            }

            $properties['pagination'] = [
                'type' => 'object',
                'properties' => $paginationPropertiesArray,
                'description' => 'Pagination',
            ];
        }

        $schema = ['type' => $this->type];

        // An empty PHP array serialises to `[]`, but both keywords must be objects in JSON
        // Schema, and an empty `required` carries no meaning either. Omit them instead.
        if ($requiredPropertyNames !== []) {
            $schema['required'] = $requiredPropertyNames;
        }

        if ($properties !== []) {
            $schema['properties'] = $properties;
        }

        return $schema;
    }
}
