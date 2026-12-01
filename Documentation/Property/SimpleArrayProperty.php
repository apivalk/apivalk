<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Property;

/**
 * Describes a one-dimensional array of scalar values (e.g. ["ids" => [23, 41, 22]]).
 *
 * Unlike {@see ArrayProperty}, which requires an object property to describe each
 * item, a simple array only needs the scalar item type. The configured type defines
 * what is written into the documentation as the array's item type.
 */
class SimpleArrayProperty extends AbstractProperty
{
    private SimpleArrayItemTypeEnum $itemType;

    public function __construct(
        string $propertyName,
        string $propertyDescription = '',
        SimpleArrayItemTypeEnum $itemType = SimpleArrayItemTypeEnum::String
    ) {
        parent::__construct($propertyName, $propertyDescription);

        $this->setItemType($itemType);
    }

    public function setItemType(SimpleArrayItemTypeEnum $itemType): self
    {
        $this->itemType = $itemType;

        return $this;
    }

    public function getItemType(): SimpleArrayItemTypeEnum
    {
        return $this->itemType;
    }

    #[\Override]
    public function getType(): string
    {
        return 'array';
    }

    #[\Override]
    public function getPhpType(): string
    {
        return $this->itemType->phpType() . '[]';
    }

    /** @return array<string, mixed> */
    #[\Override]
    public function getDocumentationArray(): array
    {
        $array = [
            'type' => $this->getType(),
            'items' => [
                'type' => $this->itemType->openApiType(),
            ],
        ];

        if ($this->getPropertyDescription() !== '') {
            $array['description'] = $this->getPropertyDescription();
        }

        if ($this->getExample() !== null) {
            $array['example'] = $this->getExample();
        }

        return $array;
    }
}
