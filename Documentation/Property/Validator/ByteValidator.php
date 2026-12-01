<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Property\Validator;

use apivalk\apivalk\Documentation\Property\ByteProperty;
use apivalk\apivalk\Http\Request\Parameter\Parameter;

class ByteValidator extends AbstractValidator
{
    #[\NoDiscard]
    #[\Override]
    public function validate(Parameter $parameter): ValidatorResult
    {
        $value = $parameter->getValue();
        if (!\is_string($value)) {
            return new ValidatorResult(false, ValidationErrorEnum::ValueIsNotAString);
        }

        /** @var ByteProperty $property */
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

        if (!preg_match('/^(?:[A-Za-z0-9+\/]{4})*(?:[A-Za-z0-9+\/]{2}==|[A-Za-z0-9+\/]{3}=)?$/', $value)) {
            return new ValidatorResult(false, ValidationErrorEnum::ValueIsNotAValidBase64String);
        }

        return new ValidatorResult(true);
    }
}
