<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Documentation\Property\Validator;

use apivalk\apivalk\Documentation\Property\Validator\ValidationErrorEnum;
use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Documentation\Property\Validator\BinaryValidator;
use apivalk\apivalk\Documentation\Property\BinaryProperty;
use apivalk\apivalk\Http\Request\Parameter\Parameter;

final class BinaryValidatorTest extends TestCase
{
    public function testValidBinary(): void
    {
        $property = new BinaryProperty('test');
        $validator = new BinaryValidator($property);

        $this->assertTrue($validator->validate(new Parameter('test', 'any string value', 'any string value'))->isSuccess());
    }

    public function testNonStringValue(): void
    {
        $property = new BinaryProperty('test');
        $validator = new BinaryValidator($property);

        $result = $validator->validate(new Parameter('test', 123, 123));
        $this->assertFalse($result->isSuccess());
        $this->assertSame(ValidationErrorEnum::ValueIsNotAString, $result->getError());
    }

    public function testMinLength(): void
    {
        $property = new BinaryProperty('test');
        $property->setMinLength(5);

        $validator = new BinaryValidator($property);

        $this->assertTrue($validator->validate(new Parameter('test', '12345', '12345'))->isSuccess());

        $result = $validator->validate(new Parameter('test', '1234', '1234'));
        $this->assertFalse($result->isSuccess());
        $this->assertSame(ValidationErrorEnum::ValueIsShorterThanMinLength, $result->getError());
    }

    public function testMaxLength(): void
    {
        $property = new BinaryProperty('test');
        $property->setMaxLength(5);

        $validator = new BinaryValidator($property);

        $this->assertTrue($validator->validate(new Parameter('test', '12345', '12345'))->isSuccess());

        $result = $validator->validate(new Parameter('test', '123456', '123456'));
        $this->assertFalse($result->isSuccess());
        $this->assertSame(ValidationErrorEnum::ValueIsLongerThanMaxLength, $result->getError());
    }

    public function testPattern(): void
    {
        $property = new BinaryProperty('test');
        $property->setPattern('/^[a-z]+$/');

        $validator = new BinaryValidator($property);

        $this->assertTrue($validator->validate(new Parameter('test', 'abcdef', 'abcdef'))->isSuccess());

        $result = $validator->validate(new Parameter('test', 'ABC', 'ABC'));
        $this->assertFalse($result->isSuccess());
        $this->assertSame(ValidationErrorEnum::ValueDoesNotMatchPattern, $result->getError());
    }
}
