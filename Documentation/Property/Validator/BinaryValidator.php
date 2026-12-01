<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Property\Validator;

use apivalk\apivalk\Documentation\Property\BinaryProperty;
use apivalk\apivalk\Http\Request\Parameter\Parameter;

class BinaryValidator extends AbstractValidator
{
    #[\NoDiscard]
    #[\Override]
    public function validate(Parameter $parameter): ValidatorResult
    {
        $value = $parameter->getValue();
        if (!\is_string($value)) {
            return new ValidatorResult(false, ValidationErrorEnum::ValueIsNotAString);
        }

        /** @var BinaryProperty $property */
        $property = $this->getProperty();

        $minLength = $property->getMinLength();
        $maxLength = $property->getMaxLength();
        $pattern = $property->getPattern();

        if ($minLength !== null && \mb_strlen($value) < $minLength) {
            return new ValidatorResult(false, ValidationErrorEnum::ValueIsShorterThanMinLength);
        }

        if ($maxLength !== null && \mb_strlen($value) > $maxLength) {
            return new ValidatorResult(false, ValidationErrorEnum::ValueIsLongerThanMaxLength);
        }

        if ($pattern !== null && !preg_match($pattern, $value)) {
            return new ValidatorResult(false, ValidationErrorEnum::ValueDoesNotMatchPattern);
        }

        return new ValidatorResult(true);
    }
}
