<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Documentation\Property\Validator;

use apivalk\apivalk\Documentation\Property\Validator\ValidationErrorEnum;
use apivalk\apivalk\Documentation\Property\SimpleArrayItemTypeEnum;
use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Documentation\Property\SimpleArrayProperty;
use apivalk\apivalk\Documentation\Property\Validator\SimpleArrayValidator;
use apivalk\apivalk\Documentation\Property\Validator\ValidatorResult;
use apivalk\apivalk\Http\Request\Parameter\Parameter;

final class SimpleArrayValidatorTest extends TestCase
{
    private function validate(SimpleArrayItemTypeEnum $itemType, int|string|array $value): ValidatorResult
    {
        $property = new SimpleArrayProperty('test', '', $itemType);
        $validator = new SimpleArrayValidator($property);

        return $validator->validate(new Parameter('test', $value, $value));
    }

    public function testNonArrayValueIsRejected(): void
    {
        $result = $this->validate(SimpleArrayItemTypeEnum::Int, 123);
        $this->assertFalse($result->isSuccess());
        $this->assertSame(ValidationErrorEnum::ValueIsNotAnArray, $result->getError());
    }

    public function testJsonStringArrayIsBuiltAndValidated(): void
    {
        $this->assertTrue($this->validate(SimpleArrayItemTypeEnum::Int, '[1, 2, 3]')->isSuccess());
        $this->assertTrue($this->validate(SimpleArrayItemTypeEnum::String, '["a", "b"]')->isSuccess());
    }

    public function testNonJsonStringIsRejected(): void
    {
        $result = $this->validate(SimpleArrayItemTypeEnum::String, 'not a json array');
        $this->assertFalse($result->isSuccess());
        $this->assertSame(ValidationErrorEnum::ValueIsNotAnArray, $result->getError());
    }

    public function testEmptyArrayIsValid(): void
    {
        $this->assertTrue($this->validate(SimpleArrayItemTypeEnum::Int, [])->isSuccess());
    }

    public function testIntArrayWithValidValues(): void
    {
        $this->assertTrue($this->validate(SimpleArrayItemTypeEnum::Int, [1, 2, 3])->isSuccess());
        // numeric strings pass validation; ParameterBagFactory casts them to int when the value is fetched
        $this->assertTrue($this->validate(SimpleArrayItemTypeEnum::Int, ['1', '2'])->isSuccess());
    }

    public function testIntArrayWithInvalidElementIsRejected(): void
    {
        $result = $this->validate(SimpleArrayItemTypeEnum::Int, [1, 'not-a-number', 3]);
        $this->assertFalse($result->isSuccess());
        $this->assertSame(ValidationErrorEnum::ValueIsNotNumeric, $result->getError());
    }

    public function testStringArrayWithInvalidElementIsRejected(): void
    {
        $result = $this->validate(SimpleArrayItemTypeEnum::String, ['a', 5]);
        $this->assertFalse($result->isSuccess());
        $this->assertSame(ValidationErrorEnum::ValueIsNotAString, $result->getError());
    }

    public function testNumberArrayWithValidValues(): void
    {
        $this->assertTrue($this->validate(SimpleArrayItemTypeEnum::Number, [1.5, 2, '3.7'])->isSuccess());
    }

    public function testNumberArrayWithInvalidElementIsRejected(): void
    {
        $result = $this->validate(SimpleArrayItemTypeEnum::Number, [1.5, 'abc']);
        $this->assertFalse($result->isSuccess());
        $this->assertSame(ValidationErrorEnum::ValueIsNotNumeric, $result->getError());
    }

    public function testBoolArrayWithValidValues(): void
    {
        $this->assertTrue($this->validate(SimpleArrayItemTypeEnum::Bool, [true, false, 0, 1])->isSuccess());
    }

    public function testBoolArrayWithInvalidElementIsRejected(): void
    {
        $result = $this->validate(SimpleArrayItemTypeEnum::Bool, [true, 'maybe']);
        $this->assertFalse($result->isSuccess());
        $this->assertSame(ValidationErrorEnum::ValueIsNotBoolean, $result->getError());
    }
}
