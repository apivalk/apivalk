<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Documentation\Property;

use apivalk\apivalk\Documentation\Property\FloatFormatEnum;
use apivalk\apivalk\Documentation\Property\IntegerFormatEnum;
use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Documentation\Property\BinaryProperty;
use apivalk\apivalk\Documentation\Property\BooleanProperty;
use apivalk\apivalk\Documentation\Property\ByteProperty;
use apivalk\apivalk\Documentation\Property\DateProperty;
use apivalk\apivalk\Documentation\Property\DateTimeProperty;
use apivalk\apivalk\Documentation\Property\EnumProperty;
use apivalk\apivalk\Documentation\Property\FloatProperty;
use apivalk\apivalk\Documentation\Property\IntegerProperty;
use apivalk\apivalk\Documentation\Property\PropertySerializer;
use apivalk\apivalk\Documentation\Property\StringProperty;
use apivalk\apivalk\Documentation\Property\Validator\StringValidator;
use apivalk\apivalk\Documentation\Property\Validator\EnumValidator;
use apivalk\apivalk\Documentation\Property\Validator\DateValidator;
use apivalk\apivalk\Documentation\Property\Validator\DateTimeValidator;
use apivalk\apivalk\Documentation\Property\Validator\ByteValidator;
use apivalk\apivalk\Documentation\Property\Validator\BinaryValidator;
use apivalk\apivalk\Documentation\Property\Validator\IntegerValidator;
use apivalk\apivalk\Documentation\Property\Validator\FloatValidator;
use apivalk\apivalk\Documentation\Property\Validator\BooleanValidator;

final class PropertySerializerTest extends TestCase
{
    public function testStringProperty(): void
    {
        $property = new StringProperty('name', 'User name');
        $property->setDefault('John')
            ->setMinLength(2)
            ->setMaxLength(50)
            ->setPattern('^[a-zA-Z]+$')
            ->setIsRequired(true)
            ->setExample('Jane');

        $data = PropertySerializer::serialize($property);
        $restored = PropertySerializer::deserialize($data);

        $this->assertInstanceOf(StringProperty::class, $restored);
        $this->assertSame('name', $restored->getPropertyName());
        $this->assertSame('User name', $restored->getPropertyDescription());
        $this->assertSame('John', $restored->getDefault());
        $this->assertSame(2, $restored->getMinLength());
        $this->assertSame(50, $restored->getMaxLength());
        $this->assertSame('^[a-zA-Z]+$', $restored->getPattern());
        $this->assertTrue($restored->isRequired());
        $this->assertSame('Jane', $restored->getExample());
    }

    public function testEnumProperty(): void
    {
        $property = new EnumProperty('status', 'Contract status', ['active', 'inactive', 'pending']);
        $property->setDefault('active')
            ->setIsRequired(false)
            ->setExample('inactive');

        $data = PropertySerializer::serialize($property);
        $restored = PropertySerializer::deserialize($data);

        $this->assertInstanceOf(EnumProperty::class, $restored);
        $this->assertSame('status', $restored->getPropertyName());
        $this->assertSame('Contract status', $restored->getPropertyDescription());
        $this->assertEquals(['active', 'inactive', 'pending'], $restored->getEnums());
        $this->assertSame('active', $restored->getDefault());
        $this->assertFalse($restored->isRequired());
        $this->assertSame('inactive', $restored->getExample());
    }

    public function testDateProperty(): void
    {
        $property = new DateProperty('birthdate', 'Date of birth');
        $property->setDefault('2000-01-01')
            ->setExample('1990-05-15');

        $data = PropertySerializer::serialize($property);
        $restored = PropertySerializer::deserialize($data);

        $this->assertInstanceOf(DateProperty::class, $restored);
        $this->assertSame('birthdate', $restored->getPropertyName());
        $this->assertSame('2000-01-01', $restored->getDefault());
        $this->assertSame('date', $restored->getFormat());
        $this->assertSame('1990-05-15', $restored->getExample());
    }

    public function testDateTimeProperty(): void
    {
        $property = new DateTimeProperty('createdAt', 'Creation timestamp');
        $property->setDefault('2024-01-01T00:00:00Z')
            ->setExample('2024-06-15T12:30:00+02:00');

        $data = PropertySerializer::serialize($property);
        $restored = PropertySerializer::deserialize($data);

        $this->assertInstanceOf(DateTimeProperty::class, $restored);
        $this->assertSame('createdAt', $restored->getPropertyName());
        $this->assertSame('2024-01-01T00:00:00Z', $restored->getDefault());
        $this->assertSame('date-time', $restored->getFormat());
        $this->assertSame('2024-06-15T12:30:00+02:00', $restored->getExample());
    }

    public function testByteProperty(): void
    {
        $property = new ByteProperty('payload', 'Base64 payload');
        $property->setDefault('dGVzdA==')
            ->setMinLength(4)
            ->setMaxLength(1024)
            ->setPattern('^[A-Za-z0-9+/=]+$');

        $data = PropertySerializer::serialize($property);
        $restored = PropertySerializer::deserialize($data);

        $this->assertInstanceOf(ByteProperty::class, $restored);
        $this->assertSame('payload', $restored->getPropertyName());
        $this->assertSame('dGVzdA==', $restored->getDefault());
        $this->assertSame(4, $restored->getMinLength());
        $this->assertSame(1024, $restored->getMaxLength());
        $this->assertSame('^[A-Za-z0-9+/=]+$', $restored->getPattern());
        $this->assertSame('byte', $restored->getFormat());
    }

    public function testBinaryProperty(): void
    {
        $property = new BinaryProperty('file', 'Binary file');
        $property->setDefault('binary_data')
            ->setMinLength(1)
            ->setMaxLength(2048)
            ->setPattern('^.+$');

        $data = PropertySerializer::serialize($property);
        $restored = PropertySerializer::deserialize($data);

        $this->assertInstanceOf(BinaryProperty::class, $restored);
        $this->assertSame('file', $restored->getPropertyName());
        $this->assertSame('binary_data', $restored->getDefault());
        $this->assertSame(1, $restored->getMinLength());
        $this->assertSame(2048, $restored->getMaxLength());
        $this->assertSame('^.+$', $restored->getPattern());
        $this->assertSame('binary', $restored->getFormat());
    }

    public function testIntegerPropertyInt32(): void
    {
        $property = new IntegerProperty('age', 'User age', IntegerFormatEnum::Int32);
        $property->setMinimumValue(0)
            ->setMaximumValue(150)
            ->setIsExclusiveMinimum(true)
            ->setIsExclusiveMaximum(false)
            ->setExample('25');

        $data = PropertySerializer::serialize($property);
        $restored = PropertySerializer::deserialize($data);

        $this->assertInstanceOf(IntegerProperty::class, $restored);
        $this->assertSame('age', $restored->getPropertyName());
        $this->assertSame(IntegerFormatEnum::Int32, $restored->getFormat());
        $this->assertSame(0, $restored->getMinimumValue());
        $this->assertSame(150, $restored->getMaximumValue());
        $this->assertTrue($restored->isExclusiveMinimum());
        $this->assertFalse($restored->isExclusiveMaximum());
        $this->assertEquals('25', $restored->getExample());
    }

    public function testIntegerPropertyInt64(): void
    {
        $property = new IntegerProperty('id', 'Record ID');

        $data = PropertySerializer::serialize($property);
        $restored = PropertySerializer::deserialize($data);

        $this->assertInstanceOf(IntegerProperty::class, $restored);
        $this->assertSame(IntegerFormatEnum::Int64, $restored->getFormat());
        $this->assertNull($restored->getMinimumValue());
        $this->assertNull($restored->getMaximumValue());
        $this->assertNull($restored->isExclusiveMinimum());
        $this->assertNull($restored->isExclusiveMaximum());
    }

    public function testFloatPropertyFloat(): void
    {
        $property = new FloatProperty('price', 'Product price', FloatFormatEnum::Float);
        $property->setMinimumValue(0.01)
            ->setMaximumValue(9999.99)
            ->setIsExclusiveMinimum(false)
            ->setIsExclusiveMaximum(true)
            ->setExample('19.99');

        $data = PropertySerializer::serialize($property);
        $restored = PropertySerializer::deserialize($data);

        $this->assertInstanceOf(FloatProperty::class, $restored);
        $this->assertSame('price', $restored->getPropertyName());
        $this->assertSame(FloatFormatEnum::Float, $restored->getFormat());
        $this->assertEqualsWithDelta(0.01, $restored->getMinimumValue(), PHP_FLOAT_EPSILON);
        $this->assertEqualsWithDelta(9999.99, $restored->getMaximumValue(), PHP_FLOAT_EPSILON);
        $this->assertFalse($restored->isExclusiveMinimum());
        $this->assertTrue($restored->isExclusiveMaximum());
        $this->assertEquals('19.99', $restored->getExample());
    }

    public function testFloatPropertyDouble(): void
    {
        $property = new FloatProperty('ratio', 'Ratio value');

        $data = PropertySerializer::serialize($property);
        $restored = PropertySerializer::deserialize($data);

        $this->assertInstanceOf(FloatProperty::class, $restored);
        $this->assertSame(FloatFormatEnum::Double, $restored->getFormat());
    }

    public function testBooleanProperty(): void
    {
        $property = new BooleanProperty('active', 'Is active', true);
        $property->setExample('true');

        $data = PropertySerializer::serialize($property);
        $restored = PropertySerializer::deserialize($data);

        $this->assertInstanceOf(BooleanProperty::class, $restored);
        $this->assertSame('active', $restored->getPropertyName());
        $this->assertTrue($restored->getDefault());
        $this->assertSame('true', $restored->getExample());
    }

    public function testJsonRoundTrip(): void
    {
        $property = new EnumProperty('status', 'Status', ['active', 'inactive']);
        $property->setDefault('active');

        $data = PropertySerializer::serialize($property);
        $json = json_encode($data);
        $decoded = json_decode($json, true);
        $restored = PropertySerializer::deserialize($decoded);

        $this->assertInstanceOf(EnumProperty::class, $restored);
        $this->assertEquals(['active', 'inactive'], $restored->getEnums());
        $this->assertSame('active', $restored->getDefault());
    }

    public function testUnknownClassThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        PropertySerializer::deserialize([
            'class' => 'NonExistent\\Property',
            'name' => 'test',
            'description' => '',
        ]);
    }

    public function testValidatorsAreSerialized(): void
    {
        $property = new StringProperty('test', 'Test');
        $property->init();

        $data = PropertySerializer::serialize($property);

        $this->assertNotEmpty($data['validators']);
        $this->assertContains(StringValidator::class, $data['validators']);
    }

    public function testDeserializeRestoresValidatorsForString(): void
    {
        $property = new StringProperty('test', 'Test');
        $property->init();

        $data = PropertySerializer::serialize($property);
        $restored = PropertySerializer::deserialize($data);

        $this->assertNotEmpty($restored->getValidators());
        $this->assertInstanceOf(StringValidator::class, array_first($restored->getValidators()));
    }

    public function testDeserializeRestoresValidatorsForEnum(): void
    {
        $property = new EnumProperty('test', 'Test', ['a', 'b']);
        $property->init();

        $data = PropertySerializer::serialize($property);
        $restored = PropertySerializer::deserialize($data);

        $this->assertNotEmpty($restored->getValidators());
        $this->assertInstanceOf(EnumValidator::class, array_first($restored->getValidators()));
    }

    public function testDeserializeRestoresValidatorsForDate(): void
    {
        $property = new DateProperty('test', 'Test');
        $property->init();

        $data = PropertySerializer::serialize($property);
        $restored = PropertySerializer::deserialize($data);

        $this->assertNotEmpty($restored->getValidators());
        $this->assertInstanceOf(DateValidator::class, array_first($restored->getValidators()));
    }

    public function testDeserializeRestoresValidatorsForDateTime(): void
    {
        $property = new DateTimeProperty('test', 'Test');
        $property->init();

        $data = PropertySerializer::serialize($property);
        $restored = PropertySerializer::deserialize($data);

        $this->assertNotEmpty($restored->getValidators());
        $this->assertInstanceOf(DateTimeValidator::class, array_first($restored->getValidators()));
    }

    public function testDeserializeRestoresValidatorsForByte(): void
    {
        $property = new ByteProperty('test', 'Test');
        $property->init();

        $data = PropertySerializer::serialize($property);
        $restored = PropertySerializer::deserialize($data);

        $this->assertNotEmpty($restored->getValidators());
        $this->assertInstanceOf(ByteValidator::class, array_first($restored->getValidators()));
    }

    public function testDeserializeRestoresValidatorsForBinary(): void
    {
        $property = new BinaryProperty('test', 'Test');
        $property->init();

        $data = PropertySerializer::serialize($property);
        $restored = PropertySerializer::deserialize($data);

        $this->assertNotEmpty($restored->getValidators());
        $this->assertInstanceOf(BinaryValidator::class, array_first($restored->getValidators()));
    }

    public function testDeserializeRestoresValidatorsForInteger(): void
    {
        $property = new IntegerProperty('test', 'Test');
        $property->init();

        $data = PropertySerializer::serialize($property);
        $restored = PropertySerializer::deserialize($data);

        $this->assertNotEmpty($restored->getValidators());
        $this->assertInstanceOf(IntegerValidator::class, array_first($restored->getValidators()));
    }

    public function testDeserializeRestoresValidatorsForFloat(): void
    {
        $property = new FloatProperty('test', 'Test');
        $property->init();

        $data = PropertySerializer::serialize($property);
        $restored = PropertySerializer::deserialize($data);

        $this->assertNotEmpty($restored->getValidators());
        $this->assertInstanceOf(FloatValidator::class, array_first($restored->getValidators()));
    }

    public function testDeserializeRestoresValidatorsForBoolean(): void
    {
        $property = new BooleanProperty('test', 'Test', false);
        $property->init();

        $data = PropertySerializer::serialize($property);
        $restored = PropertySerializer::deserialize($data);

        $this->assertNotEmpty($restored->getValidators());
        $this->assertInstanceOf(BooleanValidator::class, array_first($restored->getValidators()));
    }

    public function testDeserializeRejectsACachedValidatorThatIsNoValidator(): void
    {
        $data = PropertySerializer::serialize(new StringProperty('name', 'Name'));
        $data['validators'] = [\stdClass::class];

        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessageIsOrContains('is not an');

        PropertySerializer::deserialize($data);
    }
}
