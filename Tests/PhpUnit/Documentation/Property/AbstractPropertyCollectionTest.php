<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Documentation\Property;

use apivalk\apivalk\Resource\ResourceModeEnum;
use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Documentation\Property\AbstractPropertyCollection;
use apivalk\apivalk\Documentation\Property\StringProperty;

final class AbstractPropertyCollectionTest extends TestCase
{
    public function testAbstractPropertyCollection(): void
    {
        $collection = new class(ResourceModeEnum::View) extends AbstractPropertyCollection {
            public function __construct(ResourceModeEnum $mode)
            {
                $this->addProperty(new StringProperty('subProp', 'Sub Property'));
            }
        };

        $properties = iterator_to_array($collection->getIterator());
        $this->assertCount(1, $properties);
        $this->assertInstanceOf(StringProperty::class, $properties[0]);
        $this->assertSame('subProp', $properties[0]->getPropertyName());
    }
}
