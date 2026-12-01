<?php

declare(strict_types=1);

namespace apivalk\apivalk\Router\Route\Filter;

use apivalk\apivalk\Documentation\Property\AbstractProperty;

abstract class AbstractFilter implements FilterInterface
{
    protected AbstractProperty $property;

    /** @var list<OperatorEnum> */
    private array $allowedOperators;

    /** @var array<string, mixed> */
    private array $values = [];

    /** @var array<string, string|null> */
    private array $rawValues = [];

    public function __construct(AbstractProperty $property, OperatorEnum ...$operators)
    {
        if ($operators === []) {
            throw new \InvalidArgumentException(\sprintf(
                'Filter %s on field "%s" declares no operator. Pass at least one, e.g. OperatorEnum::Eq.',
                static::class,
                $property->getPropertyName()
            ));
        }

        $supported = static::supportedOperators();

        foreach ($operators as $operator) {
            if (!\in_array($operator, $supported, true)) {
                throw new \InvalidArgumentException(\sprintf(
                    'Operator "%s" is not supported by %s on field "%s". Supported: %s.',
                    $operator->value,
                    static::class,
                    $property->getPropertyName(),
                    $this->wireNames($supported)
                ));
            }
        }

        if (\count($operators) !== \count(\array_unique(array_column($operators, 'value')))) {
            throw new \InvalidArgumentException(\sprintf(
                'Filter %s on field "%s" declares a duplicate operator.',
                static::class,
                $property->getPropertyName()
            ));
        }

        $this->property = $property->init();
        $this->allowedOperators = array_values($operators);
    }

    #[\Override]
    public function getField(): string
    {
        return $this->property->getPropertyName();
    }

    #[\Override]
    public function getProperty(): AbstractProperty
    {
        return $this->property;
    }

    /** @return list<OperatorEnum> */
    #[\Override]
    public function getAllowedOperators(): array
    {
        return $this->allowedOperators;
    }

    #[\Override]
    public function getDefaultOperator(): OperatorEnum
    {
        return $this->allowedOperators[0];
    }

    #[\Override]
    public function allows(OperatorEnum $operator): bool
    {
        return \in_array($operator, $this->allowedOperators, true);
    }

    #[\Override]
    public function has(OperatorEnum $operator): bool
    {
        return \array_key_exists($operator->value, $this->values);
    }

    #[\Override]
    public function raw(OperatorEnum $operator): ?string
    {
        return $this->rawValues[$operator->value] ?? null;
    }

    #[\Override]
    public function setCondition(OperatorEnum $operator, mixed $value, ?string $rawValue): void
    {
        if (!$this->allows($operator)) {
            throw new \InvalidArgumentException(\sprintf(
                'Operator "%s" is not allowed on field "%s". Allowed: %s.',
                $operator->value,
                $this->getField(),
                $this->wireNames($this->allowedOperators)
            ));
        }

        $this->values[$operator->value] = $value;
        $this->rawValues[$operator->value] = $rawValue;
    }

    /** @return array<string, mixed> */
    #[\Override]
    public function conditions(): array
    {
        return $this->values;
    }

    /**
     * Operator values are read as properties: `$filters->price->greaterThan`. The generated
     * shape interface types them, and keeping them off the class means autocompletion offers
     * the operators the field declares rather than every operator its type could express.
     */
    public function __get(string $accessor): mixed
    {
        $operator = OperatorEnum::fromAccessor($accessor);

        if (!$operator instanceof OperatorEnum) {
            throw new \LogicException(\sprintf(
                'Unknown filter accessor "%s" on field "%s". Available: %s.',
                $accessor,
                $this->getField(),
                \implode(', ', $this->accessorNames())
            ));
        }

        if (!$this->allows($operator)) {
            throw new \LogicException(\sprintf(
                'Operator "%s" is not declared on field "%s". Declared: %s.',
                $operator->value,
                $this->getField(),
                \implode(', ', $this->accessorNames())
            ));
        }

        if ($operator === OperatorEnum::In) {
            return $this->values[$operator->value] ?? [];
        }

        return $this->values[$operator->value] ?? null;
    }

    public function __isset(string $accessor): bool
    {
        $operator = OperatorEnum::fromAccessor($accessor);

        return $operator instanceof OperatorEnum && $this->allows($operator);
    }

    /** @return list<string> */
    private function accessorNames(): array
    {
        return array_map(static fn(OperatorEnum $operator): string => $operator->accessor(), $this->allowedOperators);
    }

    /** @param list<OperatorEnum> $operators */
    private function wireNames(array $operators): string
    {
        return \implode(', ', array_column($operators, 'value'));
    }
}
