<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Documentation\Response;

use apivalk\apivalk\Documentation\Property\Validator\ValidationErrorEnum;
use apivalk\apivalk\Documentation\Property\AbstractProperty;
use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Documentation\Response\ValidationErrorObject;
use apivalk\apivalk\Documentation\Property\AbstractPropertyCollection;

final class ValidationErrorObjectTest extends TestCase
{
    public function testErrorApivalkObject(): void
    {
        $object = new ValidationErrorObject();

        $this->assertSame('error', $object->getPropertyName());
        $this->assertSame('Error', $object->getMessage());
        $this->assertSame('Error', $object->getPropertyDescription());
        $this->assertSame('error', $object->getErrorKey());

        $error = ValidationErrorObject::create('email', 'This field is required.', ValidationErrorEnum::FieldIsRequired->value);
        $this->assertSame('This field is required.', $error->getMessage());
        $this->assertSame('email', $error->getParameter());
        $this->assertSame(ValidationErrorEnum::FieldIsRequired->value, $error->getErrorKey());

        $this->assertInstanceOf(AbstractPropertyCollection::class, $error->getPropertyCollection());
    }

    public function testWithoutValidatorResult(): void
    {
        $validationErrorObject = ValidationErrorObject::create('test', 'testMsg', 'testKey');

        $this->assertSame('error', $validationErrorObject->getPropertyName());
        $this->assertSame('Error', $validationErrorObject->getPropertyDescription());

        $this->assertSame('test', $validationErrorObject->getParameter());
        $this->assertSame('testMsg', $validationErrorObject->getMessage());
        $this->assertSame('testKey', $validationErrorObject->getErrorKey());

        $this->assertinstanceOf(AbstractPropertyCollection::class, $validationErrorObject->getPropertyCollection());
    }

    public function testDocumentedPropertiesMatchTheResponseKeys(): void
    {
        $error = ValidationErrorObject::create('email', 'This field is required.', ValidationErrorEnum::FieldIsRequired->value);

        $documented = array_map(
            static fn(AbstractProperty $property): string => $property->getPropertyName(),
            iterator_to_array($error->getPropertyCollection(), false)
        );
        $sent = array_keys($error->toArray());
        sort($documented);
        sort($sent);

        $this->assertSame($sent, $documented);
    }
}
