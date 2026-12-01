<?php

declare(strict_types=1);

namespace apivalk\apivalk\Router\Route\Filter;

use apivalk\apivalk\Documentation\Property\StringProperty;

class StringFilter extends AbstractFilter
{
    public function __construct(StringProperty $property, OperatorEnum ...$operators)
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
            OperatorEnum::Like,
            OperatorEnum::Contains,
            OperatorEnum::Null,
        ];
    }
}
