<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Documentation\Response;

use apivalk\apivalk\Documentation\Property\AbstractProperty;
use apivalk\apivalk\Resource\ResourceModeEnum;
use apivalk\apivalk\Documentation\Response\ResponseDocumentationFactory;
use apivalk\apivalk\Resource\AbstractResource;
use apivalk\apivalk\Tests\PhpUnit\Resource\Stub\AnimalResource;
use PHPUnit\Framework\TestCase;

final class ResponseDocumentationFactoryTest extends TestCase
{
    public function testViewModeIncludesAllProperties(): void
    {
        $doc = ResponseDocumentationFactory::create(new AnimalResource(), ResourceModeEnum::View);

        $names = array_map(static fn(AbstractProperty $p): string => $p->getPropertyName(), $doc->getProperties());

        $this->assertContains('animal_uuid', $names);
        $this->assertContains('name', $names);
        $this->assertContains('type', $names);
        $this->assertContains('weight', $names);
    }

    public function testListModeExcludesWeightForAnimalResource(): void
    {
        $doc = ResponseDocumentationFactory::create(new AnimalResource(), ResourceModeEnum::List);

        $names = array_map(static fn(AbstractProperty $p): string => $p->getPropertyName(), $doc->getProperties());

        $this->assertContains('animal_uuid', $names);
        $this->assertContains('name', $names);
        $this->assertNotContains('weight', $names);
    }

    public function testDescriptionIsSet(): void
    {
        $doc = ResponseDocumentationFactory::create(new AnimalResource(), ResourceModeEnum::View);

        $this->assertSame('View animal response', $doc->getDescription());
    }

    public function testIdentifierIsAlwaysIncluded(): void
    {
        foreach ([
            ResourceModeEnum::Create,
            ResourceModeEnum::Update,
            ResourceModeEnum::List,
            ResourceModeEnum::View,
            ResourceModeEnum::Delete,
        ] as $mode) {
            $doc = ResponseDocumentationFactory::create(new AnimalResource(), $mode);

            $names = array_map(static fn(AbstractProperty $p): string => $p->getPropertyName(), $doc->getProperties());

            $this->assertContains('animal_uuid', $names, "Identifier missing for mode: {$mode->value}");
        }
    }
}
