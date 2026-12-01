<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Request\Validation;

use apivalk\apivalk\Documentation\Property\Validator\ValidatorResult;

/**
 * One failed check: the parameter as the client sent it, e.g. `price[gte]`, and the validator's result.
 * The checks report violations, RequestValidator turns them into translated errors.
 */
final readonly class ValidationViolation
{
    public function __construct(public string $parameter, public ValidatorResult $result)
    {
    }
}
