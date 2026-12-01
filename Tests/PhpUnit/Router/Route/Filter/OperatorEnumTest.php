<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Router\Route\Filter;

use apivalk\apivalk\Router\Route\Filter\OperatorEnum;
use PHPUnit\Framework\TestCase;

final class OperatorEnumTest extends TestCase
{
    /**
     * The backing values travel on the wire, so changing one breaks every client.
     */
    public function testWireNames(): void
    {
        $this->assertSame('eq', OperatorEnum::Eq->value);
        $this->assertSame('neq', OperatorEnum::Neq->value);
        $this->assertSame('in', OperatorEnum::In->value);
        $this->assertSame('gt', OperatorEnum::Gt->value);
        $this->assertSame('gte', OperatorEnum::Gte->value);
        $this->assertSame('lt', OperatorEnum::Lt->value);
        $this->assertSame('lte', OperatorEnum::Lte->value);
        $this->assertSame('like', OperatorEnum::Like->value);
        $this->assertSame('contains', OperatorEnum::Contains->value);
        $this->assertSame('null', OperatorEnum::Null->value);
    }

    /**
     * Accessors are what controllers read (`$filters->price->greaterThanOrEqual`), so a rename
     * breaks every consumer the same way a wire name does.
     */
    public function testAccessorsRoundTrip(): void
    {
        $this->assertSame('greaterThanOrEqual', OperatorEnum::Gte->accessor());
        $this->assertSame('isNull', OperatorEnum::Null->accessor());

        foreach (OperatorEnum::cases() as $operator) {
            $this->assertSame($operator, OperatorEnum::fromAccessor($operator->accessor()));
        }
    }

    public function testUnknownAccessorResolvesToNull(): void
    {
        $this->assertNull(OperatorEnum::fromAccessor('greaterThanOrEquals'));
    }
}
