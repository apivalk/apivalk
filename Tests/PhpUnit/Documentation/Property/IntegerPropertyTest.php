<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Documentation\Property;

use apivalk\apivalk\Documentation\Property\IntegerFormatEnum;
use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Documentation\Property\IntegerProperty;

final class IntegerPropertyTest extends TestCase
{
    public function testIntegerProperty(): void
    {
        $property = new IntegerProperty('age', 'User Age', IntegerFormatEnum::Int32);
        $this->assertSame('integer', $property->getType());
        $this->assertSame('int', $property->getPhpType());
        $this->assertSame(IntegerFormatEnum::Int32, $property->getFormat());

        $property->setFormat(IntegerFormatEnum::Int64);
        $this->assertSame(IntegerFormatEnum::Int64, $property->getFormat());

        $property->setMinimumValue(0)
                 ->setMaximumValue(100)
                 ->setIsExclusiveMinimum(true)
                 ->setIsExclusiveMaximum(false);

        $doc = $property->getDocumentationArray();
        $this->assertEquals('integer', $doc['type']);
        $this->assertEquals('int64', $doc['format']);
        $this->assertEquals(0, $doc['minimum']);
        $this->assertEquals(100, $doc['maximum']);
        $this->assertTrue($doc['exclusiveMinimum']);
        $this->assertFalse($doc['exclusiveMaximum']);
    }
}
