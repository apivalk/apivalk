<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Property;

class BooleanProperty extends AbstractProperty
{
    public function __construct(
        string $propertyName,
        string $propertyDescription,
        private readonly bool $default
    ) {
        parent::__construct($propertyName, $propertyDescription);
    }

    #[\Override]
    public function getType(): string
    {
        return 'boolean';
    }

    #[\Override]
    public function getPhpType(): string
    {
        return 'bool';
    }

    public function getDefault(): bool
    {
        return $this->default;
    }

    #[\Override]
    public function getDocumentationArray(): array
    {
        $array = [
            'type' => $this->getType(),
            'default' => $this->getDefault(),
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
