<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Property;

class IntegerProperty extends AbstractProperty
{
    private IntegerFormatEnum $format;
    private ?int $minimumValue = null;
    private ?int $maximumValue = null;
    private ?bool $exclusiveMinimum = null;
    private ?bool $exclusiveMaximum = null;

    public function __construct(
        string $propertyName,
        string $propertyDescription = '',
        IntegerFormatEnum $format = IntegerFormatEnum::Int64
    ) {
        parent::__construct($propertyName, $propertyDescription);

        $this->setFormat($format);
    }

    #[\Override]
    public function getType(): string
    {
        return 'integer';
    }

    #[\Override]
    public function getPhpType(): string
    {
        return 'int';
    }

    public function getFormat(): IntegerFormatEnum
    {
        return $this->format;
    }

    public function setFormat(IntegerFormatEnum $format): self
    {
        $this->format = $format;

        return $this;
    }

    public function setMinimumValue(?int $minimumValue): self
    {
        $this->minimumValue = $minimumValue;

        return $this;
    }

    public function setMaximumValue(?int $maximumValue): self
    {
        $this->maximumValue = $maximumValue;

        return $this;
    }

    public function setIsExclusiveMinimum(?bool $exclusiveMinimum): self
    {
        $this->exclusiveMinimum = $exclusiveMinimum;

        return $this;
    }

    public function setIsExclusiveMaximum(?bool $exclusiveMaximum): self
    {
        $this->exclusiveMaximum = $exclusiveMaximum;

        return $this;
    }

    public function getMinimumValue(): ?int
    {
        return $this->minimumValue;
    }

    public function getMaximumValue(): ?int
    {
        return $this->maximumValue;
    }

    public function isExclusiveMinimum(): ?bool
    {
        return $this->exclusiveMinimum;
    }

    public function isExclusiveMaximum(): ?bool
    {
        return $this->exclusiveMaximum;
    }

    #[\Override]
    public function getDocumentationArray(): array
    {
        $array = [
            'type' => $this->getType(),
            'format' => $this->getFormat()->value,
        ];

        if ($this->getMinimumValue() !== null && $this->isExclusiveMinimum() !== null) {
            $array['exclusiveMinimum'] = $this->isExclusiveMinimum();
        }

        if ($this->getMaximumValue() !== null && $this->isExclusiveMaximum() !== null) {
            $array['exclusiveMaximum'] = $this->isExclusiveMaximum();
        }

        if ($this->getMinimumValue() !== null) {
            $array['minimum'] = $this->getMinimumValue();
        }

        if ($this->getMaximumValue() !== null) {
            $array['maximum'] = $this->getMaximumValue();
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
