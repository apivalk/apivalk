<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Router\Route\Filter;

use apivalk\apivalk\Documentation\Property\BooleanProperty;
use apivalk\apivalk\Router\Route\Filter\BooleanFilter;
use apivalk\apivalk\Router\Route\Filter\OperatorEnum;
use PHPUnit\Framework\TestCase;

final class BooleanFilterTest extends TestCase
{
    private function property(string $name = 'field'): BooleanProperty
    {
        return new BooleanProperty($name, 'Description', false);
    }

    public function testSupportedOperators(): void
    {
        $this->assertSame([OperatorEnum::Eq, OperatorEnum::Null], BooleanFilter::supportedOperators());
    }

    public function testDeclaredOperatorsAreKeptInOrder(): void
    {
        $filter = new BooleanFilter($this->property(), OperatorEnum::Null, OperatorEnum::Eq);

        $this->assertSame([OperatorEnum::Null, OperatorEnum::Eq], $filter->getAllowedOperators());
        $this->assertSame(OperatorEnum::Null, $filter->getDefaultOperator());
        $this->assertTrue($filter->allows(OperatorEnum::Eq));
    }

    public function testRejectsAnEmptyOperatorList(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('declares no operator');

        new BooleanFilter($this->property());
    }

    public function testRejectsAnUnsupportedOperator(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('is not supported by');

        new BooleanFilter($this->property(), OperatorEnum::In);
    }

    public function testRejectsADuplicateOperator(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('duplicate operator');

        new BooleanFilter($this->property(), OperatorEnum::Eq, OperatorEnum::Eq);
    }

    public function testConditionRoundTrip(): void
    {
        $filter = new BooleanFilter($this->property('created'), OperatorEnum::Eq);

        $this->assertFalse($filter->has(OperatorEnum::Eq));
        $this->assertNull($filter->raw(OperatorEnum::Eq));

        $filter->setCondition(OperatorEnum::Eq, true, 'true');

        $this->assertTrue($filter->has(OperatorEnum::Eq));
        $this->assertTrue($filter->equal);
        $this->assertSame('true', $filter->raw(OperatorEnum::Eq));
        $this->assertSame('created', $filter->getField());
    }

    public function testSetConditionRejectsAnUndeclaredOperator(): void
    {
        $filter = new BooleanFilter($this->property(), OperatorEnum::Eq);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('is not allowed on field');

        $filter->setCondition(OperatorEnum::Null, true, 'true');
    }

    public function testReadingAnUndeclaredOperatorThrows(): void
    {
        $filter = new BooleanFilter($this->property(), OperatorEnum::Eq);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageIsOrContains('is not declared on field');

        $filter->isNull;
    }

    public function testReadingAnUnknownAccessorThrows(): void
    {
        $filter = new BooleanFilter($this->property(), OperatorEnum::Eq);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageIsOrContains('Unknown filter accessor');

        $filter->nonsense;
    }

    public function testIssetReflectsTheDeclaredOperators(): void
    {
        $filter = new BooleanFilter($this->property(), OperatorEnum::Eq);

        $this->assertTrue(isset($filter->equal));
        $this->assertFalse(isset($filter->isNull));
    }

    public function testGetPropertyKeepsTheDeclaredProperty(): void
    {
        $property = $this->property();
        $filter = new BooleanFilter($property, OperatorEnum::Eq);

        $this->assertSame($property, $filter->getProperty());
    }
}
