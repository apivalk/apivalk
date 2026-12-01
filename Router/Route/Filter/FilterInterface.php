<?php

declare(strict_types=1);

namespace apivalk\apivalk\Router\Route\Filter;

use apivalk\apivalk\Documentation\Property\AbstractProperty;

interface FilterInterface
{
    public function getField(): string;

    /** @internal */
    public function getProperty(): AbstractProperty;

    /**
     * Operators this filter class can express at all, regardless of what a route allows.
     *
     * @internal
     *
     * @return list<OperatorEnum>
     */
    public static function supportedOperators(): array;

    /**
     * Operators allowed on this field, in declaration order.
     *
     * @internal
     *
     * @return list<OperatorEnum>
     */
    public function getAllowedOperators(): array;

    /**
     * The operator flat notation resolves to: `?status=active` means `status[eq]=active`
     * when EQ is declared first.
     *
     * @internal
     */
    public function getDefaultOperator(): OperatorEnum;

    /** @internal */
    public function allows(OperatorEnum $operator): bool;

    /** True when the client supplied this operator. */
    public function has(OperatorEnum $operator): bool;

    /** The value the client sent, verbatim. */
    public function raw(OperatorEnum $operator): ?string;

    /** @internal */
    public function setCondition(OperatorEnum $operator, mixed $value, ?string $rawValue): void;

    /**
     * Supplied conditions as wire operator name => cast value, in wire order.
     *
     * @return array<string, mixed>
     */
    public function conditions(): array;
}
