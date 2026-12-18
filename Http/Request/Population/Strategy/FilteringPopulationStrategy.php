<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Request\Population\Strategy;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Http\Request\AbstractApivalkRequest;
use apivalk\apivalk\Http\Request\Parameter\ParameterBagFactory;
use apivalk\apivalk\Http\Request\Population\RequestPopulationContext;
use apivalk\apivalk\Router\Route\Filter\FilterBag;
use apivalk\apivalk\Router\Route\Filter\FilterInterface;
use apivalk\apivalk\Router\Route\Filter\OperatorEnum;

class FilteringPopulationStrategy implements PopulationStrategyInterface
{
    #[\Override]
    public function populate(AbstractApivalkRequest $request, RequestPopulationContext $context): void
    {
        $filterBag = new FilterBag();
        $route = $context->getRoute();
        $body = $this->readQueryBody($context);
        $queryParams = $context->getServerRequest()->getQueryParams();
        $dateTimeTimezone = $context->getDateTimeTimezone();

        foreach ($route->getFilters() as $filter) {
            $field = $filter->getField();
            $clonedFilter = clone $filter;

            if ($body !== null && isset($queryParams[$field])) {
                // Both transports on one request is a contradiction, not something to merge.
                $filterBag->addViolation($field, '');
                $filterBag->set($clonedFilter);

                continue;
            }

            $supplied = $body !== null ? ($body[$field] ?? null) : ($queryParams[$field] ?? null);

            if ($this->isFlatList($supplied) && $clonedFilter->getDefaultOperator() === OperatorEnum::In) {
                // A list has no string keys, so it can never be an operator map. Flat notation
                // resolves to the first declared operator the same way a scalar does, which
                // lets `{"status": ["a", "b"]}` and `?status=a,b` mean the same thing.
                $this->setCondition($clonedFilter, OperatorEnum::In, $supplied, $dateTimeTimezone);
            } elseif (\is_array($supplied)) {
                $this->populateFromOperatorMap($clonedFilter, $filterBag, $supplied, $dateTimeTimezone);
            } elseif (\is_scalar($supplied)) {
                $this->setCondition(
                    $clonedFilter,
                    $clonedFilter->getDefaultOperator(),
                    $supplied,
                    $dateTimeTimezone,
                );
            }

            $filterBag->set($clonedFilter);
        }

        $request->setFilterBag($filterBag);
    }

    /**
     * @param mixed $supplied
     */
    private function isFlatList($supplied): bool
    {
        return \is_array($supplied) && $supplied === array_values($supplied);
    }

    /**
     * The JSON body of an RFC 10008 QUERY request, or null when this is not one.
     *
     * @return array<array-key, mixed>|null
     */
    private function readQueryBody(RequestPopulationContext $context): ?array
    {
        if (!$context->getRoute()->isQueryEnabled()) {
            return null;
        }

        // The request method is the route's (GET), the wire method tells a QUERY request apart.
        if ($context->getServerRequest()->getMethod() !== HttpMethodEnum::Query->value) {
            return null;
        }

        return $context->getBodyValues();
    }

    /**
     * @param array<mixed, mixed> $supplied
     */
    private function populateFromOperatorMap(
        FilterInterface $filter,
        FilterBag $filterBag,
        array $supplied,
        ?\DateTimeZone $dateTimeTimezone,
    ): void {
        foreach ($supplied as $wireOperator => $value) {
            $operator = \is_string($wireOperator) ? OperatorEnum::tryFrom($wireOperator) : null;

            if ($operator === null || !$filter->allows($operator)) {
                $filterBag->addViolation($filter->getField(), (string)$wireOperator);

                continue;
            }

            if (!\is_scalar($value) && ($operator !== OperatorEnum::In || !\is_array($value))) {
                $filterBag->addViolation($filter->getField(), $operator->value);

                continue;
            }

            $this->setCondition($filter, $operator, $value, $dateTimeTimezone);
        }
    }

    /**
     * @param scalar|array<mixed, mixed> $rawValue
     */
    private function setCondition(
        FilterInterface $filter,
        OperatorEnum $operator,
        $rawValue,
        ?\DateTimeZone $dateTimeTimezone,
    ): void {
        $filter->setCondition(
            $operator,
            $this->castValue($filter, $operator, $rawValue, $dateTimeTimezone),
            \is_scalar($rawValue) ? (string)$rawValue : null
        );
    }

    /**
     * @param scalar|array<mixed, mixed> $rawValue
     *
     * @return mixed
     */
    private function castValue(
        FilterInterface $filter,
        OperatorEnum $operator,
        $rawValue,
        ?\DateTimeZone $dateTimeTimezone,
    ) {
        if ($operator === OperatorEnum::Null) {
            if (\is_bool($rawValue)) {
                return $rawValue;
            }

            // A list can never mean true or false; null makes the validator report it.
            return \is_scalar($rawValue)
                ? filter_var((string)$rawValue, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
                : null;
        }

        $property = $filter->getProperty();

        if ($operator === OperatorEnum::In) {
            $items = \is_array($rawValue)
                ? $rawValue
                : array_map(trim(...), explode(',', (string)$rawValue));

            return array_map(
                static fn($item): bool|float|int|\DateTimeImmutable|string|array|null
                    => ParameterBagFactory::typeCastValueByProperty($item, $property, $dateTimeTimezone),
                array_values($items)
            );
        }

        return ParameterBagFactory::typeCastValueByProperty($rawValue, $property, $dateTimeTimezone);
    }
}
