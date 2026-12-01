<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Property\Validator;

use apivalk\apivalk\Documentation\Property\SimpleArrayItemTypeEnum;
use apivalk\apivalk\Documentation\Property\SimpleArrayProperty;
use apivalk\apivalk\Http\Request\Parameter\Parameter;

/**
 * Validates a one-dimensional array of scalars.
 *
 * Unlike {@see ArrayValidator}, which only checks that the value is an array, this
 * validator also asserts that every element matches the array's configured item type
 * (int, string, number or bool).
 *
 * The raw (pre-cast) value is validated on purpose: type casting coerces elements to the
 * item type (e.g. "abc" would become 0 for an int array), so validating the cast value
 * would let invalid input slip through.
 */
class SimpleArrayValidator extends AbstractValidator
{
    #[\NoDiscard]
    #[\Override]
    public function validate(Parameter $parameter): ValidatorResult
    {
        $value = $parameter->getRawValue();

        if (\is_string($value)) {
            $value = json_decode($value, true);
        }

        if (!\is_array($value)) {
            return new ValidatorResult(false, ValidationErrorEnum::ValueIsNotAnArray);
        }

        /** @var SimpleArrayProperty $property */
        $property = $this->getProperty();
        $itemType = $property->getItemType();

        foreach ($value as $item) {
            $itemResult = $this->validateItem($item, $itemType);
            if (!$itemResult->isSuccess()) {
                return $itemResult;
            }
        }

        return new ValidatorResult(true);
    }

    private function validateItem(mixed $item, SimpleArrayItemTypeEnum $itemType): ValidatorResult
    {
        return match ($itemType) {
            SimpleArrayItemTypeEnum::Int, SimpleArrayItemTypeEnum::Number => is_numeric($item)
                ? new ValidatorResult(true)
                : new ValidatorResult(false, ValidationErrorEnum::ValueIsNotNumeric),
            SimpleArrayItemTypeEnum::Bool => \in_array($item, [0, 1, 'true', 'false', true, false], true)
                ? new ValidatorResult(true)
                : new ValidatorResult(false, ValidationErrorEnum::ValueIsNotBoolean),
            SimpleArrayItemTypeEnum::String => \is_string($item)
                ? new ValidatorResult(true)
                : new ValidatorResult(false, ValidationErrorEnum::ValueIsNotAString),
        };
    }
}
