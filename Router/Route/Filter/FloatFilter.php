<?php

declare(strict_types=1);

namespace apivalk\apivalk\Router\Route\Filter;

use apivalk\apivalk\Documentation\Property\FloatProperty;

class FloatFilter extends AbstractFilter
{
    public function __construct(FloatProperty $property, OperatorEnum ...$operators)
    {
        parent::__construct($property, ...$operators);
    }

    /** @return list<OperatorEnum> */
    #[\Override]
    public static function supportedOperators(): array
    {
        return [
            OperatorEnum::Eq,
            OperatorEnum::Neq,
            OperatorEnum::In,
            OperatorEnum::Gt,
            OperatorEnum::Gte,
            OperatorEnum::Lt,
            OperatorEnum::Lte,
            OperatorEnum::Null,
        ];
    }
}
