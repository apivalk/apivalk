<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Documentation\Property;

use apivalk\apivalk\Documentation\Property\SimpleArrayItemTypeEnum;
use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Documentation\Property\SimpleArrayProperty;

final class SimpleArrayPropertyTest extends TestCase
{
    public function testIntArray(): void
    {
        $property = new SimpleArrayProperty('ids', 'A list of ids', SimpleArrayItemTypeEnum::Int);

        $this->assertSame('array', $property->getType());
        $this->assertSame('int[]', $property->getPhpType());
        $this->assertSame(SimpleArrayItemTypeEnum::Int, $property->getItemType());

        $doc = $property->getDocumentationArray();
        $this->assertSame('array', $doc['type']);
        $this->assertSame(['type' => 'integer'], $doc['items']);
        $this->assertSame('A list of ids', $doc['description']);
    }

    public function testDefaultsToString(): void
    {
        $property = new SimpleArrayProperty('names');

        $this->assertSame(SimpleArrayItemTypeEnum::String, $property->getItemType());
        $this->assertSame('string[]', $property->getPhpType());
        $this->assertSame(['type' => 'string'], $property->getDocumentationArray()['items']);
    }

    public function testNumberArray(): void
    {
        $property = new SimpleArrayProperty('prices', '', SimpleArrayItemTypeEnum::Number);

        $this->assertSame('float[]', $property->getPhpType());
        $this->assertSame(['type' => 'number'], $property->getDocumentationArray()['items']);
    }

    public function testBoolArray(): void
    {
        $property = new SimpleArrayProperty('flags', '', SimpleArrayItemTypeEnum::Bool);

        $this->assertSame('bool[]', $property->getPhpType());
        $this->assertSame(['type' => 'boolean'], $property->getDocumentationArray()['items']);
    }

    public function testDescriptionIsOmittedWhenEmpty(): void
    {
        $property = new SimpleArrayProperty('ids', '', SimpleArrayItemTypeEnum::Int);

        $this->assertArrayNotHasKey('description', $property->getDocumentationArray());
    }

    public function testExampleIsIncludedWhenSet(): void
    {
        $property = new SimpleArrayProperty('ids', '', SimpleArrayItemTypeEnum::Int);
        $property->setExample('[23, 41, 22]');

        $this->assertSame('[23, 41, 22]', $property->getDocumentationArray()['example']);
    }
}
