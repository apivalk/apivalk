<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Documentation\Property\Validator;

use apivalk\apivalk\Documentation\Property\Validator\ValidationErrorEnum;
use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Documentation\Property\Validator\ValidatorResult;

final class ValidatorResultTest extends TestCase
{
    public function testValidatorResult(): void
    {
        $result = new ValidatorResult(true);
        $this->assertTrue($result->isSuccess());
        $this->assertNull($result->getErrorKey());

        $result = new ValidatorResult(false, ValidationErrorEnum::ValueIsNotNumeric);
        $this->assertFalse($result->isSuccess());
        $this->assertSame(ValidationErrorEnum::ValueIsNotNumeric, $result->getError());
        $this->assertSame('This value is not numeric.', $result->getLocalizedErrorMessage());
    }

    public function testWireKeyAndMessageOfABuiltInError(): void
    {
        $result = new ValidatorResult(false, ValidationErrorEnum::FieldIsRequired);

        $this->assertSame('field_is_required', $result->getErrorKey());
        $this->assertSame('This field is required.', $result->getLocalizedErrorMessage());
    }

    /**
     * Custom validators report keys apivalk does not know; they travel unchanged and double as message.
     */
    public function testACustomKeyPassesThroughUnchanged(): void
    {
        $result = new ValidatorResult(false, 'iban_checksum_mismatch');

        $this->assertSame('iban_checksum_mismatch', $result->getError());
        $this->assertSame('iban_checksum_mismatch', $result->getErrorKey());
        $this->assertSame('iban_checksum_mismatch', $result->getLocalizedErrorMessage());
    }
}
