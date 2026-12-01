<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Documentation\Property;

use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Documentation\Property\StringProperty;

final class StringPropertyTest extends TestCase
{
    public function testStringProperty(): void
    {
        $property = new StringProperty('name', 'User Name');
        $this->assertSame('string', $property->getType());
        $this->assertSame('string', $property->getPhpType());

        $property->setDefault('default-val')
                 ->setMinLength(2)
                 ->setMaxLength(10)
                 ->setPattern('/^[a-z]+$/');

        $doc = $property->getDocumentationArray();
        $this->assertEquals('string', $doc['type']);
        $this->assertEquals('default-val', $doc['default']);
        $this->assertEquals(2, $doc['minLength']);
        $this->assertEquals(10, $doc['maxLength']);
        $this->assertEquals('^[a-z]+$', $doc['pattern']);
        $this->assertEquals('User Name', $doc['description']);
        $this->assertArrayNotHasKey('format', $doc);
        $this->assertArrayNotHasKey('enum', $doc);
    }
}
