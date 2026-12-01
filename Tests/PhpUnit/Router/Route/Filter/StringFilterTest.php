<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Router\Route\Filter;

use apivalk\apivalk\Documentation\Property\StringProperty;
use apivalk\apivalk\Router\Route\Filter\StringFilter;
use apivalk\apivalk\Router\Route\Filter\OperatorEnum;
use PHPUnit\Framework\TestCase;

final class StringFilterTest extends TestCase
{
    private function property(string $name = 'field'): StringProperty
    {
        return new StringProperty($name, 'Description');
    }

    public function testSupportedOperators(): void
    {
        $this->assertSame([OperatorEnum::Eq, OperatorEnum::Neq, OperatorEnum::In, OperatorEnum::Like, OperatorEnum::Contains, OperatorEnum::Null], StringFilter::supportedOperators());
    }

    public function testDeclaredOperatorsAreKeptInOrder(): void
    {
        $filter = new StringFilter($this->property(), OperatorEnum::Neq, OperatorEnum::Eq);

        $this->assertSame([OperatorEnum::Neq, OperatorEnum::Eq], $filter->getAllowedOperators());
        $this->assertSame(OperatorEnum::Neq, $filter->getDefaultOperator());
        $this->assertTrue($filter->allows(OperatorEnum::Eq));
    }

    public function testRejectsAnEmptyOperatorList(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('declares no operator');

        new StringFilter($this->property());
    }

    public function testRejectsAnUnsupportedOperator(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('is not supported by');

        new StringFilter($this->property(), OperatorEnum::Gt);
    }

    public function testRejectsADuplicateOperator(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('duplicate operator');

        new StringFilter($this->property(), OperatorEnum::Eq, OperatorEnum::Eq);
    }

    public function testConditionRoundTrip(): void
    {
        $filter = new StringFilter($this->property('created'), OperatorEnum::Eq);

        $this->assertFalse($filter->has(OperatorEnum::Eq));
        $this->assertNull($filter->raw(OperatorEnum::Eq));

        $filter->setCondition(OperatorEnum::Eq, 'abc', 'abc');

        $this->assertTrue($filter->has(OperatorEnum::Eq));
        $this->assertSame('abc', $filter->equal);
        $this->assertSame('abc', $filter->raw(OperatorEnum::Eq));
        $this->assertSame('created', $filter->getField());
    }

    public function testSetConditionRejectsAnUndeclaredOperator(): void
    {
        $filter = new StringFilter($this->property(), OperatorEnum::Eq);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('is not allowed on field');

        $filter->setCondition(OperatorEnum::Neq, 'abc', 'abc');
    }

    public function testReadingAnUndeclaredOperatorThrows(): void
    {
        $filter = new StringFilter($this->property(), OperatorEnum::Eq);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageIsOrContains('is not declared on field');

        $filter->notEqual;
    }

    public function testReadingAnUnknownAccessorThrows(): void
    {
        $filter = new StringFilter($this->property(), OperatorEnum::Eq);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageIsOrContains('Unknown filter accessor');

        $filter->nonsense;
    }

    public function testIssetReflectsTheDeclaredOperators(): void
    {
        $filter = new StringFilter($this->property(), OperatorEnum::Eq);

        $this->assertTrue(isset($filter->equal));
        $this->assertFalse(isset($filter->notEqual));
    }

    public function testGetPropertyKeepsTheDeclaredProperty(): void
    {
        $property = $this->property();
        $filter = new StringFilter($property, OperatorEnum::Eq);

        $this->assertSame($property, $filter->getProperty());
    }

    public function testInIsAList(): void
    {
        $filter = new StringFilter($this->property(), OperatorEnum::In);
        $this->assertSame([], $filter->in);

        $filter->setCondition(OperatorEnum::In, ['abc'], 'abc');
        $this->assertSame(['abc'], $filter->in);
    }
}
