<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Property\Validator;

use apivalk\apivalk\Http\Request\Parameter\Parameter;

class DateValidator extends AbstractValidator
{
    #[\NoDiscard]
    #[\Override]
    public function validate(Parameter $parameter): ValidatorResult
    {
        $rawValue = $parameter->getRawValue();
        if (!\is_string($rawValue)) {
            return new ValidatorResult(false, ValidationErrorEnum::ValueIsNotAValidDate);
        }

        $date = \DateTimeImmutable::createFromFormat('Y-m-d', $rawValue);
        $isValidDate = $date && $date->format('Y-m-d') === $rawValue;

        if (!$isValidDate) {
            return new ValidatorResult(false, ValidationErrorEnum::ValueIsNotAValidDate);
        }

        return new ValidatorResult(true);
    }
}
