<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Router\Route\Filter;

use apivalk\apivalk\Documentation\Property\DateTimeProperty;
use apivalk\apivalk\Router\Route\Filter\DateTimeFilter;
use apivalk\apivalk\Router\Route\Filter\OperatorEnum;
use PHPUnit\Framework\TestCase;

final class DateTimeFilterTest extends TestCase
{
    private function property(string $name = 'field'): DateTimeProperty
    {
        return new DateTimeProperty($name, 'Description');
    }

    public function testSupportedOperators(): void
    {
        $this->assertSame([OperatorEnum::Eq, OperatorEnum::Neq, OperatorEnum::In, OperatorEnum::Gt, OperatorEnum::Gte, OperatorEnum::Lt, OperatorEnum::Lte, OperatorEnum::Null], DateTimeFilter::supportedOperators());
    }

    public function testDeclaredOperatorsAreKeptInOrder(): void
    {
        $filter = new DateTimeFilter($this->property(), OperatorEnum::Neq, OperatorEnum::Eq);

        $this->assertSame([OperatorEnum::Neq, OperatorEnum::Eq], $filter->getAllowedOperators());
        $this->assertSame(OperatorEnum::Neq, $filter->getDefaultOperator());
        $this->assertTrue($filter->allows(OperatorEnum::Eq));
    }

    public function testRejectsAnEmptyOperatorList(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('declares no operator');

        new DateTimeFilter($this->property());
    }

    public function testRejectsAnUnsupportedOperator(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('is not supported by');

        new DateTimeFilter($this->property(), OperatorEnum::Like);
    }

    public function testRejectsADuplicateOperator(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('duplicate operator');

        new DateTimeFilter($this->property(), OperatorEnum::Eq, OperatorEnum::Eq);
    }

    public function testConditionRoundTrip(): void
    {
        $filter = new DateTimeFilter($this->property('created'), OperatorEnum::Eq);

        $this->assertFalse($filter->has(OperatorEnum::Eq));
        $this->assertNull($filter->raw(OperatorEnum::Eq));

        $filter->setCondition(OperatorEnum::Eq, new \DateTime('2026-01-15T10:00:00+00:00'), '2026-01-15T10:00:00+00:00');

        $this->assertTrue($filter->has(OperatorEnum::Eq));
        $this->assertEquals(new \DateTime('2026-01-15T10:00:00+00:00'), $filter->equal);
        $this->assertSame('2026-01-15T10:00:00+00:00', $filter->raw(OperatorEnum::Eq));
        $this->assertSame('created', $filter->getField());
    }

    public function testSetConditionRejectsAnUndeclaredOperator(): void
    {
        $filter = new DateTimeFilter($this->property(), OperatorEnum::Eq);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('is not allowed on field');

        $filter->setCondition(OperatorEnum::Neq, new \DateTime('2026-01-15T10:00:00+00:00'), '2026-01-15T10:00:00+00:00');
    }

    public function testReadingAnUndeclaredOperatorThrows(): void
    {
        $filter = new DateTimeFilter($this->property(), OperatorEnum::Eq);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageIsOrContains('is not declared on field');

        $filter->notEqual;
    }

    public function testReadingAnUnknownAccessorThrows(): void
    {
        $filter = new DateTimeFilter($this->property(), OperatorEnum::Eq);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageIsOrContains('Unknown filter accessor');

        $filter->nonsense;
    }

    public function testIssetReflectsTheDeclaredOperators(): void
    {
        $filter = new DateTimeFilter($this->property(), OperatorEnum::Eq);

        $this->assertTrue(isset($filter->equal));
        $this->assertFalse(isset($filter->notEqual));
    }

    public function testGetPropertyKeepsTheDeclaredProperty(): void
    {
        $property = $this->property();
        $filter = new DateTimeFilter($property, OperatorEnum::Eq);

        $this->assertSame($property, $filter->getProperty());
    }

    public function testInIsAList(): void
    {
        $filter = new DateTimeFilter($this->property(), OperatorEnum::In);
        $this->assertSame([], $filter->in);

        $filter->setCondition(OperatorEnum::In, [new \DateTime('2026-01-15T10:00:00+00:00')], '2026-01-15T10:00:00+00:00');
        $this->assertCount(1, $filter->in);
        $this->assertInstanceOf(\DateTime::class, $filter->in[0]);
    }
}
