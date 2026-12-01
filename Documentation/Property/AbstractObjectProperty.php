<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Property;

abstract class AbstractObjectProperty extends AbstractProperty
{
    abstract public function getPropertyCollection(): AbstractPropertyCollection;

    #[\Override]
    final public function getType(): string
    {
        return 'object';
    }

    #[\Override]
    final public function getPhpType(): string
    {
        return static::class;
    }

    /** @return array<string, mixed> */
    abstract public function toArray(): array;

    #[\Override]
    final public function getDocumentationArray(): array
    {
        $array = [
            'type' => $this->getType(),
            'properties' => [],
        ];

        $required = [];

        /** @var AbstractProperty $property */
        foreach ($this->getPropertyCollection() as $property) {
            $array['properties'][$property->getPropertyName()] = $property->getDocumentationArray();

            if ($property->isRequired()) {
                $required[] = $property->getPropertyName();
            }
        }

        if ($required !== []) {
            $array['required'] = $required;
        }

        if ($this->getPropertyDescription() !== '') {
            $array['description'] = $this->getPropertyDescription();
        }

        return $array;
    }
}
