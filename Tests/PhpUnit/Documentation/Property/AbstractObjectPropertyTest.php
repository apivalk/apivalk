<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Documentation\Property;

use apivalk\apivalk\Resource\ResourceModeEnum;
use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Documentation\Property\AbstractObjectProperty;
use apivalk\apivalk\Documentation\Property\AbstractPropertyCollection;
use apivalk\apivalk\Documentation\Property\StringProperty;

final class AbstractObjectPropertyTest extends TestCase
{
    public function testAbstractObjectProperty(): void
    {
        $collection = new class(ResourceModeEnum::View) extends AbstractPropertyCollection {
            public function __construct(ResourceModeEnum $mode)
            {
                $this->addProperty(new StringProperty('subProp', 'Sub Property'));
            }
        };

        $objectProperty = new class('obj', 'Object Description', $collection) extends AbstractObjectProperty {
            public function __construct($name, $desc, private $coll) {
                parent::__construct($name, $desc);
            }
            public function getPropertyCollection(): AbstractPropertyCollection {
                return $this->coll;
            }

            public function toArray(): array
            {
                return [];
            }
        };

        $this->assertSame('object', $objectProperty->getType());
        $doc = $objectProperty->getDocumentationArray();
        $this->assertEquals('object', $doc['type']);
        $this->assertArrayHasKey('subProp', $doc['properties']);
        $this->assertEquals(['subProp'], $doc['required']);
        $this->assertEquals('Object Description', $doc['description']);
    }
}
