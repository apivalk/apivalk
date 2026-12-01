<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Request\Parameter;

class Parameter
{
    /**
     * @param mixed[]|bool|\DateTimeInterface|float|int|string|null $value
     * @param mixed[]|bool|float|int|string|null $rawValue
     */
    public function __construct(
        private readonly string $name,
        private array|bool|\DateTimeInterface|float|int|string|null $value,
        private array|bool|float|int|string|null $rawValue
    ) {
    }

    public function getName(): string
    {
        return $this->name;
    }

    /** @return mixed[]|bool|\DateTimeInterface|float|int|string|null */
    public function getValue(): array|bool|\DateTimeInterface|float|int|string|null
    {
        return $this->value;
    }

    /** @param mixed[]|bool|\DateTimeInterface|float|int|string|null $value */
    public function setValue(array|bool|\DateTimeInterface|float|int|string|null $value): void
    {
        $this->value = $value;
    }

    /** @return mixed[]|bool|float|int|string|null */
    public function getRawValue(): array|bool|float|int|string|null
    {
        return $this->rawValue;
    }
    
    /** @param mixed[]|bool|float|int|string|null $rawValue */
    public function setRawValue(array|bool|float|int|string|null $rawValue): void
    {
        $this->rawValue = $rawValue;
    }
}
