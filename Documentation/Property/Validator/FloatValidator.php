<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Property\Validator;

use apivalk\apivalk\Documentation\Property\FloatProperty;
use apivalk\apivalk\Http\Request\Parameter\Parameter;

class FloatValidator extends AbstractValidator
{
    #[\NoDiscard]
    #[\Override]
    public function validate(Parameter $parameter): ValidatorResult
    {
        $value = $parameter->getValue();
        if (!is_numeric($value)) {
            return new ValidatorResult(false, ValidationErrorEnum::ValueIsNotNumeric);
        }

        $value = (float) $value;

        /** @var FloatProperty $property */
        $property = $this->getProperty();

        $minimumValue = $property->getMinimumValue();
        $maximumValue = $property->getMaximumValue();

        if ($minimumValue !== null) {
            $minimumValidation = $property->isExclusiveMinimum() === true
                ? $value > $minimumValue
                : $value >= $minimumValue;

            if (!$minimumValidation) {
                return new ValidatorResult(false, ValidationErrorEnum::ValueIsLowerThanMinimum);
            }
        }

        if ($maximumValue !== null) {
            $maximumValidation = $property->isExclusiveMaximum() === true
                ? $value < $maximumValue
                : $value <= $maximumValue;

            if (!$maximumValidation) {
                return new ValidatorResult(false, ValidationErrorEnum::ValueIsHigherThanMaximum);
            }
        }

        return new ValidatorResult(true);
    }
}
