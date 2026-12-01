<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Property\Validator;

use apivalk\apivalk\Http\Request\Parameter\Parameter;

class DateTimeValidator extends AbstractValidator
{
    #[\NoDiscard]
    #[\Override]
    public function validate(Parameter $parameter): ValidatorResult
    {
        $rawValue = $parameter->getRawValue();
        if (!\is_string($rawValue)) {
            return new ValidatorResult(false, ValidationErrorEnum::ValueIsNotAValidDateTime);
        }

        $dateTime = \DateTimeImmutable::createFromFormat(\DateTimeInterface::RFC3339, $rawValue);
        // getLastErrors() is false unless the parse produced a warning, e.g. for 2026-02-30
        $isValidDateTime = $dateTime instanceof \DateTimeImmutable && \DateTimeImmutable::getLastErrors() === false;

        if (!$isValidDateTime) {
            return new ValidatorResult(false, ValidationErrorEnum::ValueIsNotAValidDateTime);
        }

        return new ValidatorResult(true);
    }
}
