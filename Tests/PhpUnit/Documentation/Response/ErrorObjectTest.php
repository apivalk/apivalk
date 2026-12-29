<?php

declare(strict_types=1);

namespace Documentation\Response;

use apivalk\apivalk\Resource\ResourceModeEnum;
use apivalk\apivalk\Documentation\Property\AbstractProperty;
use apivalk\apivalk\Documentation\Property\AbstractPropertyCollection;
use apivalk\apivalk\Documentation\Response\ErrorObject;
use apivalk\apivalk\Documentation\Response\ErrorObjectPropertyCollection;
use PHPUnit\Framework\TestCase;

final class ErrorObjectTest extends TestCase
{
    public function testPopulateAndGetters(): void
    {
        $obj = new ErrorObject();
        $obj->populate('validation_failed', 'Name is required.');

        $this->assertSame('validation_failed', $obj->getErrorKey());
        $this->assertSame('Name is required.', $obj->getMessage());
    }

    public function testCreateReturnsAPopulatedError(): void
    {
        $errorObject = ErrorObject::create('pet_not_found', 'This pet does not exist.');

        $this->assertSame('pet_not_found', $errorObject->getErrorKey());
        $this->assertSame('This pet does not exist.', $errorObject->getMessage());
    }

    public function testToArray(): void
    {
        $obj = new ErrorObject();
        $obj->populate('unauthorized', 'Missing token.');

        $this->assertSame(
            [
                'key' => 'unauthorized',
                'message' => 'Missing token.',
            ],
            $obj->toArray()
        );
    }

    public function testGetPropertyCollectionReturnsExpectedCollection(): void
    {
        $obj = new ErrorObject();
        $collection = $obj->getPropertyCollection();

        $this->assertInstanceOf(AbstractPropertyCollection::class, $collection);
        $this->assertInstanceOf(ErrorObjectPropertyCollection::class, $collection);

        if (method_exists($collection, 'getMode')) {
            $this->assertSame(ResourceModeEnum::View, $collection->getMode());
        }
    }

    public function testDocumentedPropertiesMatchTheResponseKeys(): void
    {
        $obj = new ErrorObject();
        $obj->populate('not_found', 'Not found.');

        $documented = array_map(
            static fn(AbstractProperty $property): string => $property->getPropertyName(),
            iterator_to_array($obj->getPropertyCollection(), false)
        );
        $sent = array_keys($obj->toArray());
        sort($documented);
        sort($sent);

        $this->assertSame($sent, $documented);
    }
}
