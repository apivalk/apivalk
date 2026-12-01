<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Property;

class ArrayProperty extends AbstractProperty
{
    public function __construct(
        string $propertyName,
        string $propertyDescription,
        private readonly AbstractObjectProperty $objectProperty
    ) {
        parent::__construct($propertyName, $propertyDescription);
    }

    #[\Override]
    public function getType(): string
    {
        return 'array';
    }

    #[\Override]
    public function getPhpType(): string
    {
        return 'array';
    }

    public function getObjectProperty(): AbstractObjectProperty
    {
        return $this->objectProperty;
    }

    #[\Override]
    public function getDocumentationArray(): array
    {
        return [
            'type' => $this->getType(),
            'items' => $this->getObjectProperty()->getDocumentationArray(),
            'description' => $this->getPropertyDescription(),
        ];
    }
}
