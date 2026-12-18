<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Request\Validation;

use apivalk\apivalk\Documentation\Property\Validator\ValidationErrorEnum;
use apivalk\apivalk\Documentation\Property\Validator\ValidatorResult;
use apivalk\apivalk\Http\Request\Parameter\Parameter;
use apivalk\apivalk\Router\Route\Filter\FilterBag;
use apivalk\apivalk\Router\Route\Filter\FilterInterface;
use apivalk\apivalk\Router\Route\Filter\OperatorEnum;

/**
 * Checks the filters of a request: operators the field does not allow, values that fail the field's
 * validators, and condition pairs that can never match.
 */
final readonly class FilterValidator
{
    /**
     * Lower and upper bound operator pairs.
     *
     * @var list<array{OperatorEnum, OperatorEnum}>
     */
    private const array RANGE_PAIRS = [
        [OperatorEnum::Gt, OperatorEnum::Lt],
        [OperatorEnum::Gt, OperatorEnum::Lte],
        [OperatorEnum::Gte, OperatorEnum::Lt],
        [OperatorEnum::Gte, OperatorEnum::Lte],
    ];

    /** @return list<ValidationViolation> */
    #[\NoDiscard]
    public function validate(FilterBag $filterBag): array
    {
        $violations = [];

        foreach ($filterBag->getViolations() as $violation) {
            $violations[] = $violation['operator'] === ''
                ? $this->violation($violation['field'], ValidationErrorEnum::FilterSentTwice)
                : $this->violation(
                    \sprintf('%s[%s]', $violation['field'], $violation['operator']),
                    ValidationErrorEnum::FilterOperatorIsNotAllowed
                );
        }

        /** @var FilterInterface $filter */
        foreach ($filterBag->getIterator() as $filter) {
            $conditions = $filter->conditions();

            // Filters are optional query parameters (the OpenAPI document says so); one the client left out is
            // not an error, whatever the underlying property declares for bodies.
            if ($conditions === []) {
                continue;
            }

            foreach ($conditions as $wireOperator => $value) {
                array_push(
                    $violations,
                    ...$this->validateCondition($filter, OperatorEnum::from((string)$wireOperator), $value)
                );
            }

            array_push($violations, ...$this->validateLogic($filter));
        }

        return $violations;
    }

    /** @return list<ValidationViolation> */
    private function validateCondition(FilterInterface $filter, OperatorEnum $operator, mixed $value): array
    {
        $parameterName = \sprintf('%s[%s]', $filter->getField(), $operator->value);

        if ($operator === OperatorEnum::Null) {
            return $value === null ? [$this->violation($parameterName, ValidationErrorEnum::ValueIsNotBoolean)] : [];
        }

        $rawValue = $filter->raw($operator);

        if (!\is_array($value)) {
            return $this->runPropertyValidators($filter, $parameterName, $value, $rawValue);
        }

        // A JSON body carries a real list, a query string carries one comma-separated string.
        $rawItems = $rawValue === null ? [] : \array_map(trim(...), \explode(',', $rawValue));

        if ($value === [] || $rawItems === ['']) {
            return [$this->violation($parameterName, ValidationErrorEnum::FilterRangeIsEmpty)];
        }

        $violations = [];
        foreach ($value as $index => $item) {
            array_push(
                $violations,
                ...$this->runPropertyValidators($filter, $parameterName, $item, $rawItems[$index] ?? null)
            );
        }

        return $violations;
    }

    /** @return list<ValidationViolation> */
    private function runPropertyValidators(
        FilterInterface $filter,
        string $parameterName,
        mixed $value,
        ?string $rawValue
    ): array {
        $parameter = new Parameter($filter->getField(), $value, $rawValue);
        $violations = [];

        foreach ($filter->getProperty()->getValidators() as $validator) {
            $result = $validator->validate($parameter);

            if (!$result->isSuccess()) {
                $violations[] = new ValidationViolation($parameterName, $result);
            }
        }

        return $violations;
    }

    /**
     * Combinations that can never match, e.g. `value[gte]=100&value[lte]=10`.
     *
     * @return list<ValidationViolation>
     */
    private function validateLogic(FilterInterface $filter): array
    {
        $conditions = $filter->conditions();
        $violations = [];

        foreach (self::RANGE_PAIRS as [$lower, $upper]) {
            if (!isset($conditions[$lower->value], $conditions[$upper->value])) {
                continue;
            }

            // Equal bounds select exactly one value when both are inclusive, and nothing when either is exclusive.
            $isInclusive = $lower === OperatorEnum::Gte && $upper === OperatorEnum::Lte;
            $isEmpty = $isInclusive
                ? $conditions[$lower->value] > $conditions[$upper->value]
                : $conditions[$lower->value] >= $conditions[$upper->value];

            if ($isEmpty) {
                $violations[] = $this->logicViolation($filter, $lower, $upper);
            }
        }

        if (isset($conditions[OperatorEnum::Eq->value], $conditions[OperatorEnum::Neq->value])
            && $conditions[OperatorEnum::Eq->value] == $conditions[OperatorEnum::Neq->value]) {
            $violations[] = $this->logicViolation($filter, OperatorEnum::Eq, OperatorEnum::Neq);
        }

        if (!isset($conditions[OperatorEnum::Eq->value])) {
            return $violations;
        }

        $equals = $conditions[OperatorEnum::Eq->value];
        $bound = static fn(OperatorEnum $operator): mixed => $conditions[$operator->value] ?? null;
        $excluded = [
            [OperatorEnum::Gt, $bound(OperatorEnum::Gt) !== null && $equals <= $bound(OperatorEnum::Gt)],
            [OperatorEnum::Gte, $bound(OperatorEnum::Gte) !== null && $equals < $bound(OperatorEnum::Gte)],
            [OperatorEnum::Lt, $bound(OperatorEnum::Lt) !== null && $equals >= $bound(OperatorEnum::Lt)],
            [OperatorEnum::Lte, $bound(OperatorEnum::Lte) !== null && $equals > $bound(OperatorEnum::Lte)],
        ];

        foreach ($excluded as [$operator, $isExcluded]) {
            if ($isExcluded) {
                $violations[] = $this->logicViolation($filter, OperatorEnum::Eq, $operator);
            }
        }

        return $violations;
    }

    private function logicViolation(FilterInterface $filter, OperatorEnum $left, OperatorEnum $right): ValidationViolation
    {
        return $this->violation(
            \sprintf('%s[%s]+[%s]', $filter->getField(), $left->value, $right->value),
            ValidationErrorEnum::FilterRangeIsEmpty
        );
    }

    private function violation(string $parameter, ValidationErrorEnum $error): ValidationViolation
    {
        return new ValidationViolation($parameter, new ValidatorResult(false, $error));
    }
}
