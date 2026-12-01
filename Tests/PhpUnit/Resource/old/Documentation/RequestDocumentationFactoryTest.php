<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Resource\Documentation;

use apivalk\apivalk\Documentation\Property\AbstractProperty;
use apivalk\apivalk\Resource\ResourceModeEnum;
use apivalk\apivalk\Documentation\Request\RequestDocumentationFactory;
use apivalk\apivalk\Documentation\Response\ResponseDocumentationFactory;
use apivalk\apivalk\Resource\AbstractResource;
use apivalk\apivalk\Tests\PhpUnit\Resource\Stub\AnimalResource;
use PHPUnit\Framework\TestCase;

final class RequestDocumentationFactoryTest extends TestCase
{
    public function testCreateResponseDocumentationViewMode(): void
    {
        $resource = new AnimalResource();
        $doc = ResponseDocumentationFactory::create(
            $resource,
            ResourceModeEnum::View
        );

        $propertyNames = array_map(fn(AbstractProperty $p): string => $p->getPropertyName(), $doc->getProperties());

        // identifier + view properties (name, type, weight)
        $this->assertContains('animal_uuid', $propertyNames);
        $this->assertContains('name', $propertyNames);
        $this->assertContains('type', $propertyNames);
        $this->assertContains('weight', $propertyNames);
    }

    public function testCreateResponseDocumentationListMode(): void
    {
        $resource = new AnimalResource();
        $doc = ResponseDocumentationFactory::create(
            $resource,
            ResourceModeEnum::List
        );

        $propertyNames = array_map(fn(AbstractProperty $p): string => $p->getPropertyName(), $doc->getProperties());

        // weight is excluded from list mode
        $this->assertContains('animal_uuid', $propertyNames);
        $this->assertContains('name', $propertyNames);
        $this->assertContains('type', $propertyNames);
        $this->assertNotContains('weight', $propertyNames);
    }

    public function testCreateRequestDocumentationCreateMode(): void
    {
        $resource = new AnimalResource();
        $doc = RequestDocumentationFactory::createRequestDocumentation(
            $resource,
            ResourceModeEnum::Create
        );

        $bodyPropertyNames = array_keys($doc->getBodyProperties());
        $pathPropertyNames = array_keys($doc->getPathProperties());

        $this->assertContains('name', $bodyPropertyNames);
        $this->assertContains('type', $bodyPropertyNames);
        $this->assertContains('weight', $bodyPropertyNames);
        $this->assertEmpty($pathPropertyNames);
    }

    public function testCreateRequestDocumentationUpdateMode(): void
    {
        $resource = new AnimalResource();
        $doc = RequestDocumentationFactory::createRequestDocumentation(
            $resource,
            ResourceModeEnum::Update
        );

        $bodyPropertyNames = array_keys($doc->getBodyProperties());

        // All body properties present but not required
        $this->assertContains('name', $bodyPropertyNames);
        $this->assertContains('type', $bodyPropertyNames);
        $this->assertContains('weight', $bodyPropertyNames);

        foreach ($doc->getBodyProperties() as $property) {
            $this->assertFalse(
                $property->isRequired(),
                sprintf('Body property "%s" should be optional in update mode', $property->getPropertyName())
            );
        }

        // Path properties come from the route's pathProperty() declarations, not from the resource
        $this->assertEmpty($doc->getPathProperties());
    }

    public function testCreateRequestDocumentationViewMode(): void
    {
        $resource = new AnimalResource();
        $doc = RequestDocumentationFactory::createRequestDocumentation(
            $resource,
            ResourceModeEnum::View
        );

        // View mode has no body and no path properties; path params come from the route
        $this->assertEmpty($doc->getBodyProperties());
        $this->assertEmpty($doc->getPathProperties());
    }

    public function testCreateRequestDocumentationDeleteMode(): void
    {
        $resource = new AnimalResource();
        $doc = RequestDocumentationFactory::createRequestDocumentation(
            $resource,
            ResourceModeEnum::Delete
        );

        // Delete mode has no body and no path properties; path params come from the route
        $this->assertEmpty($doc->getBodyProperties());
        $this->assertEmpty($doc->getPathProperties());
    }

    public function testCreateRequestDocumentationListMode(): void
    {
        $resource = new AnimalResource();
        $doc = RequestDocumentationFactory::createRequestDocumentation(
            $resource,
            ResourceModeEnum::List
        );

        $this->assertEmpty($doc->getBodyProperties());
        $this->assertEmpty($doc->getPathProperties());
    }

    public function testResponseDocumentationDescription(): void
    {
        $resource = new AnimalResource();
        $doc = ResponseDocumentationFactory::create(
            $resource,
            ResourceModeEnum::View
        );

        $this->assertSame('View animal response', $doc->getDescription());
    }
}
