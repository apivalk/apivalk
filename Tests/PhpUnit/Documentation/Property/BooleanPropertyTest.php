<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Documentation\Property;

use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Documentation\Property\BooleanProperty;

final class BooleanPropertyTest extends TestCase
{
    public function testBooleanProperty(): void
    {
        $property = new BooleanProperty('active', 'Is Active', true);
        $this->assertSame('boolean', $property->getType());
        $this->assertSame('bool', $property->getPhpType());
        $this->assertTrue($property->getDefault());

        $doc = $property->getDocumentationArray();
        $this->assertEquals('boolean', $doc['type']);
        $this->assertTrue($doc['default']);
        $this->assertEquals('Is Active', $doc['description']);
    }
}
