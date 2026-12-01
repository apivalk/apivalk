<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Request\Validation;

use apivalk\apivalk\Documentation\Property\IntegerProperty;
use apivalk\apivalk\Documentation\Property\Validator\ValidationErrorEnum;
use apivalk\apivalk\Http\Request\Validation\FilterValidator;
use apivalk\apivalk\Http\Request\Validation\ValidationViolation;
use apivalk\apivalk\Router\Route\Filter\FilterBag;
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
