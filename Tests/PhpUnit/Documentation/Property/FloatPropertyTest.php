<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Documentation\Property;

use apivalk\apivalk\Documentation\Property\FloatFormatEnum;
use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Documentation\Property\FloatProperty;

final class FloatPropertyTest extends TestCase
{
    public function testFloatProperty(): void
    {
        $property = new FloatProperty('price', 'Product Price', FloatFormatEnum::Float);
        $this->assertSame('number', $property->getType());
        $this->assertSame('float', $property->getPhpType());
        $this->assertSame(FloatFormatEnum::Float, $property->getFormat());

        $property->setFormat(FloatFormatEnum::Double);
        $this->assertSame(FloatFormatEnum::Double, $property->getFormat());

        $property->setMinimumValue(0)
                 ->setMaximumValue(100.5)
                 ->setIsExclusiveMinimum(true)
                 ->setIsExclusiveMaximum(false);

        $doc = $property->getDocumentationArray();
        $this->assertEquals('number', $doc['type']);
        $this->assertEquals('double', $doc['format']);
        $this->assertEqualsWithDelta(0.0, $doc['minimum'], PHP_FLOAT_EPSILON);
        $this->assertEqualsWithDelta(100.5, $doc['maximum'], PHP_FLOAT_EPSILON);
        $this->assertTrue($doc['exclusiveMinimum']);
        $this->assertFalse($doc['exclusiveMaximum']);
    }
}
