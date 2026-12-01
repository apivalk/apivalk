<?php

declare(strict_types=1);

namespace apivalk\apivalk\Router\Route\Filter;

use apivalk\apivalk\Documentation\Property\DateTimeProperty;

class DateTimeFilter extends AbstractFilter
{
    public function __construct(DateTimeProperty $property, OperatorEnum ...$operators)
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
