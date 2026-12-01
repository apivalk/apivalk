<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Documentation\Property;

use apivalk\apivalk\Resource\ResourceModeEnum;
use apivalk\apivalk\Documentation\Property\AbstractPropertyCollection;
use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Documentation\Property\ArrayProperty;
use apivalk\apivalk\Documentation\Property\AbstractObjectProperty;

final class ArrayPropertyTest extends TestCase
{
    public function testArrayProperty(): void
    {
        $objectProperty = new class('obj', 'desc') extends AbstractObjectProperty {
            public function toArray(): array
            {
                return [];
            }

            public function getPropertyCollection(): AbstractPropertyCollection {
                return new class(ResourceModeEnum::View) extends AbstractPropertyCollection {
                    public function __construct($mode) {}
                };
            }
        };

        $arrayProperty = new ArrayProperty('list', 'A list', $objectProperty);
        $this->assertSame('array', $arrayProperty->getType());
        
        $arrayDoc = $arrayProperty->getDocumentationArray();
        $this->assertEquals('array', $arrayDoc['type']);
        $this->assertEquals($objectProperty->getDocumentationArray(), $arrayDoc['items']);
        $this->assertEquals('A list', $arrayDoc['description']);
    }
}
