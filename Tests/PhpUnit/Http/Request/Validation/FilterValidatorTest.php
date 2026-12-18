<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Request\Validation;

use apivalk\apivalk\Documentation\Property\DateProperty;
use apivalk\apivalk\Documentation\Property\DateTimeProperty;
use apivalk\apivalk\Documentation\Property\FloatProperty;
use apivalk\apivalk\Documentation\Property\IntegerProperty;
use apivalk\apivalk\Documentation\Property\Validator\ValidationErrorEnum;
use apivalk\apivalk\Http\Request\Validation\FilterValidator;
use apivalk\apivalk\Http\Request\Validation\ValidationViolation;
use apivalk\apivalk\Router\Route\Filter\DateFilter;
use apivalk\apivalk\Router\Route\Filter\DateTimeFilter;
use apivalk\apivalk\Router\Route\Filter\FilterBag;
use apivalk\apivalk\Router\Route\Filter\FilterInterface;
use apivalk\apivalk\Router\Route\Filter\FloatFilter;
use apivalk\apivalk\Router\Route\Filter\IntegerFilter;
use apivalk\apivalk\Router\Route\Filter\OperatorEnum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FilterValidatorTest extends TestCase
{
    public function testConditionsThatCanMatchPass(): void
    {
        $violations = $this->validate([
            [OperatorEnum::Gte, 10],
            [OperatorEnum::Lte, 100],
            [OperatorEnum::Neq, 50],
        ]);

        $this->assertSame([], $violations);
    }

    /** @return \Iterator<string, array{OperatorEnum, int, OperatorEnum, int}> */
    public static function rangesThatCanNeverMatch(): \Iterator
    {
        yield 'gt above lt' => [OperatorEnum::Gt, 10, OperatorEnum::Lt, 3];
        yield 'gt above lte' => [OperatorEnum::Gt, 10, OperatorEnum::Lte, 3];
        yield 'gte above lt' => [OperatorEnum::Gte, 10, OperatorEnum::Lt, 3];
        yield 'gte above lte' => [OperatorEnum::Gte, 10, OperatorEnum::Lte, 3];
    }

    #[DataProvider('rangesThatCanNeverMatch')]
    public function testARangeThatCanNeverMatchIsReported(
        OperatorEnum $lower,
        int $lowerValue,
        OperatorEnum $upper,
        int $upperValue
    ): void {
        $violations = $this->validate([[$lower, $lowerValue], [$upper, $upperValue]]);

        $this->assertSame(
            [[\sprintf('amount[%s]+[%s]', $lower->value, $upper->value), ValidationErrorEnum::FilterRangeIsEmpty]],
            $this->summarise($violations)
        );
    }

    public function testEqualBoundsOfAnInclusiveRangeStillMatch(): void
    {
        $this->assertSame([], $this->validate([[OperatorEnum::Gte, 10], [OperatorEnum::Lte, 10]]));
    }

    /** @return \Iterator<string, array{OperatorEnum, OperatorEnum}> */
    public static function rangesWithAnExclusiveBound(): \Iterator
    {
        yield 'gt and lt' => [OperatorEnum::Gt, OperatorEnum::Lt];
        yield 'gt and lte' => [OperatorEnum::Gt, OperatorEnum::Lte];
        yield 'gte and lt' => [OperatorEnum::Gte, OperatorEnum::Lt];
    }

    #[DataProvider('rangesWithAnExclusiveBound')]
    public function testEqualBoundsOfARangeWithAnExclusiveBoundAreReported(
        OperatorEnum $lower,
        OperatorEnum $upper
    ): void {
        $violations = $this->validate([[$lower, 5], [$upper, 5]]);

        $this->assertSame(
            [[\sprintf('amount[%s]+[%s]', $lower->value, $upper->value), ValidationErrorEnum::FilterRangeIsEmpty]],
            $this->summarise($violations)
        );
    }

    /** @return \Iterator<string, array{OperatorEnum, OperatorEnum}> */
    public static function rangePairs(): \Iterator
    {
        yield 'gt and lt' => [OperatorEnum::Gt, OperatorEnum::Lt];
        yield 'gt and lte' => [OperatorEnum::Gt, OperatorEnum::Lte];
        yield 'gte and lt' => [OperatorEnum::Gte, OperatorEnum::Lt];
        yield 'gte and lte' => [OperatorEnum::Gte, OperatorEnum::Lte];
    }

    #[DataProvider('rangePairs')]
    public function testALowerBoundBelowTheUpperBoundPasses(OperatorEnum $lower, OperatorEnum $upper): void
    {
        $this->assertSame([], $this->validate([[$lower, 5], [$upper, 10]]));
    }

    /** @return \Iterator<string, array{FilterInterface, list<array{string, mixed}>}> */
    public static function equalBoundsPerFilterType(): \Iterator
    {
        $price = new FloatFilter(new FloatProperty('price')->init(), OperatorEnum::Gt, OperatorEnum::Lte);
        $price->setCondition(OperatorEnum::Gt, 1.5, '1.5');
        $price->setCondition(OperatorEnum::Lte, 1.5, '1.5');
        yield 'float gt and lte' => [$price, [['price[gt]+[lte]', ValidationErrorEnum::FilterRangeIsEmpty]]];

        $day = new DateFilter(new DateProperty('day')->init(), OperatorEnum::Gte, OperatorEnum::Lt);
        $day->setCondition(OperatorEnum::Gte, new \DateTimeImmutable('2026-11-01'), '2026-11-01');
        $day->setCondition(OperatorEnum::Lt, new \DateTimeImmutable('2026-11-01'), '2026-11-01');
        yield 'date gte and lt' => [$day, [['day[gte]+[lt]', ValidationErrorEnum::FilterRangeIsEmpty]]];

        $modifiedAt = new DateTimeFilter(
            new DateTimeProperty('modified_at')->init(),
            OperatorEnum::Gte,
            OperatorEnum::Lt
        );
        $modifiedAt->setCondition(
            OperatorEnum::Gte,
            new \DateTimeImmutable('2026-11-01T10:00:00+00:00'),
            '2026-11-01T10:00:00+00:00'
        );
        $modifiedAt->setCondition(
            OperatorEnum::Lt,
            new \DateTimeImmutable('2026-11-01T12:00:00+02:00'),
            '2026-11-01T12:00:00+02:00'
        );
        yield 'date-time gte and lt at the same instant in two time zones' => [
            $modifiedAt,
            [['modified_at[gte]+[lt]', ValidationErrorEnum::FilterRangeIsEmpty]],
        ];

        $createdAt = new DateTimeFilter(
            new DateTimeProperty('created_at')->init(),
            OperatorEnum::Gte,
            OperatorEnum::Lte
        );
        $createdAt->setCondition(
            OperatorEnum::Gte,
            new \DateTimeImmutable('2026-11-01T10:00:00+00:00'),
            '2026-11-01T10:00:00+00:00'
        );
        $createdAt->setCondition(
            OperatorEnum::Lte,
            new \DateTimeImmutable('2026-11-01T10:00:00+00:00'),
            '2026-11-01T10:00:00+00:00'
        );
        yield 'date-time gte and lte at the same instant' => [$createdAt, []];
    }

    /** @param list<array{string, mixed}> $expected */
    #[DataProvider('equalBoundsPerFilterType')]
    public function testEqualBoundsAreCheckedForEveryComparableFilterType(
        FilterInterface $filter,
        array $expected
    ): void {
        $this->assertSame($expected, $this->summarise($this->validateFilter($filter)));
    }

    /** @return \Iterator<string, array{OperatorEnum, int}> */
    public static function boundsThatExcludeTheEqualValue(): \Iterator
    {
        yield 'gt at eq' => [OperatorEnum::Gt, 5];
        yield 'gte above eq' => [OperatorEnum::Gte, 6];
        yield 'lt at eq' => [OperatorEnum::Lt, 5];
        yield 'lte below eq' => [OperatorEnum::Lte, 4];
    }

    #[DataProvider('boundsThatExcludeTheEqualValue')]
    public function testAnEqualValueOutsideABoundIsReported(OperatorEnum $bound, int $boundValue): void
    {
        $violations = $this->validate([[OperatorEnum::Eq, 5], [$bound, $boundValue]]);

        $this->assertSame(
            [[\sprintf('amount[eq]+[%s]', $bound->value), ValidationErrorEnum::FilterRangeIsEmpty]],
            $this->summarise($violations)
        );
    }

    public function testEqualAndNotEqualToTheSameValueIsReported(): void
    {
        $violations = $this->validate([[OperatorEnum::Eq, 5], [OperatorEnum::Neq, 5]]);

        $this->assertSame([['amount[eq]+[neq]', ValidationErrorEnum::FilterRangeIsEmpty]], $this->summarise($violations));
    }

    public function testEveryItemOfAnInListIsValidated(): void
    {
        $violations = $this->validate([[OperatorEnum::In, [1, 'two', 3], '1,two,3']]);

        $this->assertSame([['amount[in]', ValidationErrorEnum::ValueIsNotNumeric]], $this->summarise($violations));
    }

    public function testAnEmptyInListIsReported(): void
    {
        $violations = $this->validate([[OperatorEnum::In, [], '']]);

        $this->assertSame([['amount[in]', ValidationErrorEnum::FilterRangeIsEmpty]], $this->summarise($violations));
    }

    public function testAValueTheFieldsValidatorsRejectIsReportedWithItsOperator(): void
    {
        $violations = $this->validate([[OperatorEnum::Gt, 'ten', 'ten']]);

        $this->assertSame([['amount[gt]', ValidationErrorEnum::ValueIsNotNumeric]], $this->summarise($violations));
    }

    public function testAFilterSentTwiceIsReportedOnTheField(): void
    {
        $filterBag = new FilterBag();
        $filterBag->addViolation('amount', '');

        $this->assertSame(
            [['amount', ValidationErrorEnum::FilterSentTwice]],
            $this->summarise(new FilterValidator()->validate($filterBag))
        );
    }

    public function testAnOperatorTheFieldDoesNotAllowIsReportedWithIt(): void
    {
        $filterBag = new FilterBag();
        $filterBag->addViolation('amount', 'like');

        $this->assertSame(
            [['amount[like]', ValidationErrorEnum::FilterOperatorIsNotAllowed]],
            $this->summarise(new FilterValidator()->validate($filterBag))
        );
    }

    public function testAFilterWithoutConditionsIsNoError(): void
    {
        $this->assertSame([], $this->validate([]));
    }

    /**
     * @param list<array{0: OperatorEnum, 1: mixed, 2?: string}> $conditions operator, typed value, raw value
     *
     * @return list<ValidationViolation>
     */
    private function validate(array $conditions): array
    {
        $filter = new IntegerFilter(
            new IntegerProperty('amount')->init(),
            OperatorEnum::Eq,
            OperatorEnum::Neq,
            OperatorEnum::Gt,
            OperatorEnum::Gte,
            OperatorEnum::Lt,
            OperatorEnum::Lte,
            OperatorEnum::In
        );

        foreach ($conditions as $condition) {
            $filter->setCondition($condition[0], $condition[1], $condition[2] ?? (string)$condition[1]);
        }

        return $this->validateFilter($filter);
    }

    /** @return list<ValidationViolation> */
    private function validateFilter(FilterInterface $filter): array
    {
        $filterBag = new FilterBag();
        $filterBag->set($filter);

        return new FilterValidator()->validate($filterBag);
    }

    /**
     * @param list<ValidationViolation> $violations
     *
     * @return list<array{string, mixed}>
     */
    private function summarise(array $violations): array
    {
        return array_map(
            static fn(ValidationViolation $violation): array => [$violation->parameter, $violation->result->getError()],
            $violations
        );
    }
}
