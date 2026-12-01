<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Property;

class DateTimeProperty extends AbstractProperty
{
    private ?string $default = null;

    #[\Override]
    public function getType(): string
    {
        return 'string';
    }

    public function getFormat(): string
    {
        return 'date-time';
    }

    #[\Override]
    public function getPhpType(): string
    {
        return '\DateTimeImmutable';
    }

    /**
     * ISO 8601 / RFC 3339 datetime pattern.
     * Accepts both Zulu time (Z) and numeric timezone offsets (+HH:MM / -HH:MM).
     */
    public function getPattern(): string
    {
        return '^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(Z|[+-]\d{2}:\d{2})$';
    }

    public function setDefault(?string $default): self
    {
        $this->default = $default;

        return $this;
    }

    public function getDefault(): ?string
    {
        return $this->default;
    }

    #[\Override]
    public function getDocumentationArray(): array
    {
        $array = [
            'type' => $this->getType(),
            'format' => $this->getFormat(),
            'pattern' => $this->getPattern(),
        ];

        if ($this->getDefault() !== null) {
            $array['default'] = $this->getDefault();
        }

        if ($this->getPropertyDescription() !== '') {
            $array['description'] = $this->getPropertyDescription();
        }

        if ($this->getExample() !== null) {
            $array['example'] = $this->getExample();
        }

        return $array;
    }
}
