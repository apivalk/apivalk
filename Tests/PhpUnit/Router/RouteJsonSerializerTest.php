<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Router;

use apivalk\apivalk\Documentation\Property\FloatFormatEnum;
use apivalk\apivalk\Documentation\Property\IntegerFormatEnum;
use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Http\Request\Parameter\Parameter;
use apivalk\apivalk\Documentation\Property\BinaryProperty;
use apivalk\apivalk\Documentation\Property\ByteProperty;
use apivalk\apivalk\Documentation\Property\DateProperty;
use apivalk\apivalk\Documentation\Property\DateTimeProperty;
use apivalk\apivalk\Documentation\Property\EnumProperty;
use apivalk\apivalk\Documentation\Property\FloatProperty;
use apivalk\apivalk\Documentation\Property\IntegerProperty;
use apivalk\apivalk\Documentation\Property\StringProperty;
use apivalk\apivalk\Router\RateLimit\IpRateLimit;
use apivalk\apivalk\Router\Route\Filter\BinaryFilter;
use apivalk\apivalk\Router\Route\Filter\OperatorEnum;
use apivalk\apivalk\Router\Route\Filter\ByteFilter;
use apivalk\apivalk\Router\Route\Filter\DateFilter;
use apivalk\apivalk\Router\Route\Filter\DateTimeFilter;
use apivalk\apivalk\Router\Route\Filter\EnumFilter;
use apivalk\apivalk\Router\Route\Filter\FilterInterface;
use apivalk\apivalk\Router\Route\Filter\FloatFilter;
use apivalk\apivalk\Router\Route\Filter\IntegerFilter;
use apivalk\apivalk\Router\Route\Filter\StringFilter;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Router\Route\RouteJsonSerializer;
use PHPUnit\Framework\TestCase;

final class RouteJsonSerializerTest extends TestCase
{
    public function testSerializeDeserialize(): void
    {
        $route = new Route(
            '/users',
            HttpMethodEnum::Get,
            'User list',
            null,
            [],
            null,
            new IpRateLimit('ip_limit', 10, 60)
        );

        $serialized = RouteJsonSerializer::serialize($route);
        $this->assertEquals('/users', $serialized['url']);
        $this->assertEquals('GET', $serialized['method']);
        $this->assertEquals('User list', $serialized['description']);
        $this->assertEquals('apivalk\apivalk\Router\RateLimit\IpRateLimit', $serialized['rateLimit']['class']);
        $this->assertEquals('ip_limit', $serialized['rateLimit']['name']);

        $json = json_encode($serialized);
        $deserialized = RouteJsonSerializer::deserialize($json);

        $this->assertSame($route->getUrl(), $deserialized->getUrl());
        $this->assertSame($route->getMethod()->value, $deserialized->getMethod()->value);
        $this->assertEquals($route->getDescription(), $deserialized->getDescription());
        $this->assertNull($deserialized->getSummary());
        $this->assertInstanceOf(IpRateLimit::class, $deserialized->getRateLimit());
        $this->assertSame('ip_limit', $deserialized->getRateLimit()->getName());
    }

    public function testSerializeDeserializeWithSummary(): void
    {
        $route = new Route(
            '/users',
            HttpMethodEnum::Get,
            'User list',
            'Test',
            [],
            null,
            new IpRateLimit('ip_limit', 10, 60)
        );

        $serialized = RouteJsonSerializer::serialize($route);
        $this->assertEquals('Test', $serialized['summary']);

        $json = json_encode($serialized);
        $deserialized = RouteJsonSerializer::deserialize($json);

        $this->assertEquals($route->getSummary(), $deserialized->getSummary());
    }

    public function testSerializeDeserializeWithoutRateLimit(): void
    {
        $route = new Route(
            '/users',
            HttpMethodEnum::Get
        );

        $serialized = RouteJsonSerializer::serialize($route);
        $this->assertNull($serialized['rateLimit']);

        $json = json_encode($serialized);
        $deserialized = RouteJsonSerializer::deserialize($json);

        $this->assertNull($deserialized->getRateLimit());
    }

    public function testStringFilterRoundTrip(): void
    {
        $property = new StringProperty('name', 'User name');
        $property->setMinLength(2)->setMaxLength(100)->setPattern('^[a-zA-Z]+$')->setDefault('John');

        $route = $this->createRouteWithFilters([
                                                   new StringFilter($property, OperatorEnum::Eq),
                                               ]);

        $deserialized = $this->serializeAndDeserialize($route);

        $this->assertCount(1, $deserialized->getFilters());
        $filter = $deserialized->getFilters()[0];
        $this->assertInstanceOf(StringFilter::class, $filter);
        $this->assertSame([OperatorEnum::Eq], $filter->getAllowedOperators());

        /** @var StringProperty $restoredProperty */
        $restoredProperty = $filter->getProperty();
        $this->assertInstanceOf(StringProperty::class, $restoredProperty);
        $this->assertSame('name', $restoredProperty->getPropertyName());
        $this->assertSame('User name', $restoredProperty->getPropertyDescription());
        $this->assertSame(2, $restoredProperty->getMinLength());
        $this->assertSame(100, $restoredProperty->getMaxLength());
        $this->assertSame('^[a-zA-Z]+$', $restoredProperty->getPattern());
        $this->assertSame('John', $restoredProperty->getDefault());
    }

    public function testEnumFilterRoundTrip(): void
    {
        $property = new EnumProperty('status', 'Contract status', ['active', 'inactive', 'pending']);
        $property->setDefault('active');

        $route = $this->createRouteWithFilters([
                                                   new EnumFilter($property, OperatorEnum::Eq),
                                               ]);

        $deserialized = $this->serializeAndDeserialize($route);

        $this->assertCount(1, $deserialized->getFilters());
        $filter = $deserialized->getFilters()[0];
        $this->assertInstanceOf(EnumFilter::class, $filter);
        $this->assertSame([OperatorEnum::Eq], $filter->getAllowedOperators());

        /** @var EnumProperty $restoredProperty */
        $restoredProperty = $filter->getProperty();
        $this->assertInstanceOf(EnumProperty::class, $restoredProperty);
        $this->assertSame('status', $restoredProperty->getPropertyName());
        $this->assertEquals(['active', 'inactive', 'pending'], $restoredProperty->getEnums());
        $this->assertSame('active', $restoredProperty->getDefault());
    }

    public function testDateFilterRoundTrip(): void
    {
        $property = new DateProperty('birthdate', 'Date of birth');
        $property->setDefault('2000-01-01');

        $route = $this->createRouteWithFilters([
                                                   new DateFilter($property, OperatorEnum::Eq),
                                               ]);

        $deserialized = $this->serializeAndDeserialize($route);

        $this->assertCount(1, $deserialized->getFilters());
        $filter = $deserialized->getFilters()[0];
        $this->assertInstanceOf(DateFilter::class, $filter);

        /** @var DateProperty $restoredProperty */
        $restoredProperty = $filter->getProperty();
        $this->assertInstanceOf(DateProperty::class, $restoredProperty);
        $this->assertSame('birthdate', $restoredProperty->getPropertyName());
        $this->assertSame('date', $restoredProperty->getFormat());
        $this->assertSame('2000-01-01', $restoredProperty->getDefault());
    }

    public function testDateTimeFilterRoundTrip(): void
    {
        $property = new DateTimeProperty('createdAt', 'Creation timestamp');
        $property->setDefault('2024-01-01T00:00:00Z');

        $route = $this->createRouteWithFilters([
                                                   new DateTimeFilter($property, OperatorEnum::Eq),
                                               ]);

        $deserialized = $this->serializeAndDeserialize($route);

        $this->assertCount(1, $deserialized->getFilters());
        $filter = $deserialized->getFilters()[0];
        $this->assertInstanceOf(DateTimeFilter::class, $filter);

        /** @var DateTimeProperty $restoredProperty */
        $restoredProperty = $filter->getProperty();
        $this->assertInstanceOf(DateTimeProperty::class, $restoredProperty);
        $this->assertSame('createdAt', $restoredProperty->getPropertyName());
        $this->assertSame('date-time', $restoredProperty->getFormat());
        $this->assertSame('2024-01-01T00:00:00Z', $restoredProperty->getDefault());
    }

    public function testByteFilterRoundTrip(): void
    {
        $property = new ByteProperty('payload', 'Base64 payload');
        $property->setMinLength(4)->setMaxLength(1024)->setPattern('^[A-Za-z0-9+/=]+$')->setDefault('dGVzdA==');

        $route = $this->createRouteWithFilters([
                                                   new ByteFilter($property, OperatorEnum::Eq),
                                               ]);

        $deserialized = $this->serializeAndDeserialize($route);

        $this->assertCount(1, $deserialized->getFilters());
        $filter = $deserialized->getFilters()[0];
        $this->assertInstanceOf(ByteFilter::class, $filter);

        /** @var ByteProperty $restoredProperty */
        $restoredProperty = $filter->getProperty();
        $this->assertInstanceOf(ByteProperty::class, $restoredProperty);
        $this->assertSame('payload', $restoredProperty->getPropertyName());
        $this->assertSame(4, $restoredProperty->getMinLength());
        $this->assertSame(1024, $restoredProperty->getMaxLength());
        $this->assertSame('^[A-Za-z0-9+/=]+$', $restoredProperty->getPattern());
        $this->assertSame('dGVzdA==', $restoredProperty->getDefault());
        $this->assertSame('byte', $restoredProperty->getFormat());
    }

    public function testBinaryFilterRoundTrip(): void
    {
        $property = new BinaryProperty('file', 'Binary data');
        $property->setMinLength(1)->setMaxLength(2048)->setPattern('^.+$')->setDefault('data');

        $route = $this->createRouteWithFilters([
                                                   new BinaryFilter($property, OperatorEnum::Eq),
                                               ]);

        $deserialized = $this->serializeAndDeserialize($route);

        $this->assertCount(1, $deserialized->getFilters());
        $filter = $deserialized->getFilters()[0];
        $this->assertInstanceOf(BinaryFilter::class, $filter);

        /** @var BinaryProperty $restoredProperty */
        $restoredProperty = $filter->getProperty();
        $this->assertInstanceOf(BinaryProperty::class, $restoredProperty);
        $this->assertSame('file', $restoredProperty->getPropertyName());
        $this->assertSame(1, $restoredProperty->getMinLength());
        $this->assertSame(2048, $restoredProperty->getMaxLength());
        $this->assertSame('^.+$', $restoredProperty->getPattern());
        $this->assertSame('data', $restoredProperty->getDefault());
        $this->assertSame('binary', $restoredProperty->getFormat());
    }

    public function testIntegerFilterRoundTrip(): void
    {
        $property = new IntegerProperty('age', 'User age', IntegerFormatEnum::Int32);
        $property->setMinimumValue(0)
            ->setMaximumValue(150)
            ->setIsExclusiveMinimum(true)
            ->setIsExclusiveMaximum(false);

        $route = $this->createRouteWithFilters([
                                                   new IntegerFilter($property, OperatorEnum::Gt),
                                               ]);

        $deserialized = $this->serializeAndDeserialize($route);

        $this->assertCount(1, $deserialized->getFilters());
        $filter = $deserialized->getFilters()[0];
        $this->assertInstanceOf(IntegerFilter::class, $filter);
        $this->assertSame([OperatorEnum::Gt], $filter->getAllowedOperators());

        /** @var IntegerProperty $restoredProperty */
        $restoredProperty = $filter->getProperty();
        $this->assertInstanceOf(IntegerProperty::class, $restoredProperty);
        $this->assertSame('age', $restoredProperty->getPropertyName());
        $this->assertSame(IntegerFormatEnum::Int32, $restoredProperty->getFormat());
        $this->assertSame(0, $restoredProperty->getMinimumValue());
        $this->assertSame(150, $restoredProperty->getMaximumValue());
        $this->assertTrue($restoredProperty->isExclusiveMinimum());
        $this->assertFalse($restoredProperty->isExclusiveMaximum());
    }

    public function testFloatFilterRoundTrip(): void
    {
        $property = new FloatProperty('price', 'Product price', FloatFormatEnum::Float);
        $property->setMinimumValue(0.01)
            ->setMaximumValue(9999.99)
            ->setIsExclusiveMinimum(false)
            ->setIsExclusiveMaximum(true);

        $route = $this->createRouteWithFilters([
                                                   new FloatFilter($property, OperatorEnum::Lt),
                                               ]);

        $deserialized = $this->serializeAndDeserialize($route);

        $this->assertCount(1, $deserialized->getFilters());
        $filter = $deserialized->getFilters()[0];
        $this->assertInstanceOf(FloatFilter::class, $filter);
        $this->assertSame([OperatorEnum::Lt], $filter->getAllowedOperators());

        /** @var FloatProperty $restoredProperty */
        $restoredProperty = $filter->getProperty();
        $this->assertInstanceOf(FloatProperty::class, $restoredProperty);
        $this->assertSame('price', $restoredProperty->getPropertyName());
        $this->assertSame(FloatFormatEnum::Float, $restoredProperty->getFormat());
        $this->assertEqualsWithDelta(0.01, $restoredProperty->getMinimumValue(), 0.001);
        $this->assertEqualsWithDelta(9999.99, $restoredProperty->getMaximumValue(), 0.001);
        $this->assertFalse($restoredProperty->isExclusiveMinimum());
        $this->assertTrue($restoredProperty->isExclusiveMaximum());
    }

    public function testAllFilterTypesTogetherRoundTrip(): void
    {
        $stringProp = new StringProperty('name', 'Name');
        $stringProp->setMinLength(1)->setMaxLength(255);

        $enumProp = new EnumProperty('status', 'Status', ['active', 'inactive']);

        $dateProp = new DateProperty('date', 'Date');

        $dateTimeProp = new DateTimeProperty('timestamp', 'Timestamp');

        $byteProp = new ByteProperty('payload', 'Payload');
        $byteProp->setMinLength(4);

        $binaryProp = new BinaryProperty('file', 'File');
        $binaryProp->setMaxLength(5000);

        $intProp = new IntegerProperty('count', 'Count', IntegerFormatEnum::Int32);
        $intProp->setMinimumValue(0)->setIsExclusiveMinimum(false);

        $floatProp = new FloatProperty('amount', 'Amount', FloatFormatEnum::Double);
        $floatProp->setMaximumValue(100000.0)->setIsExclusiveMaximum(false);

        $filters = [
            new StringFilter($stringProp, OperatorEnum::Like),
            new EnumFilter($enumProp, OperatorEnum::In),
            new DateFilter($dateProp, OperatorEnum::Gt),
            new DateTimeFilter($dateTimeProp, OperatorEnum::Lt),
            new ByteFilter($byteProp, OperatorEnum::Eq),
            new BinaryFilter($binaryProp, OperatorEnum::Eq),
            new IntegerFilter($intProp, OperatorEnum::Eq),
            new FloatFilter($floatProp, OperatorEnum::Gt),
        ];

        $route = $this->createRouteWithFilters($filters);
        $deserialized = $this->serializeAndDeserialize($route);

        $restoredFilters = $deserialized->getFilters();
        $this->assertCount(8, $restoredFilters);

        $this->assertInstanceOf(StringFilter::class, $restoredFilters[0]);
        $this->assertInstanceOf(StringProperty::class, $restoredFilters[0]->getProperty());
        $this->assertSame([OperatorEnum::Like], $restoredFilters[0]->getAllowedOperators());
        $this->assertSame(1, $restoredFilters[0]->getProperty()->getMinLength());
        $this->assertSame(255, $restoredFilters[0]->getProperty()->getMaxLength());

        $this->assertInstanceOf(EnumFilter::class, $restoredFilters[1]);
        $this->assertInstanceOf(EnumProperty::class, $restoredFilters[1]->getProperty());
        $this->assertSame([OperatorEnum::In], $restoredFilters[1]->getAllowedOperators());
        $this->assertEquals(['active', 'inactive'], $restoredFilters[1]->getProperty()->getEnums());

        $this->assertInstanceOf(DateFilter::class, $restoredFilters[2]);
        $this->assertInstanceOf(DateProperty::class, $restoredFilters[2]->getProperty());
        $this->assertSame([OperatorEnum::Gt], $restoredFilters[2]->getAllowedOperators());

        $this->assertInstanceOf(DateTimeFilter::class, $restoredFilters[3]);
        $this->assertInstanceOf(DateTimeProperty::class, $restoredFilters[3]->getProperty());
        $this->assertSame([OperatorEnum::Lt], $restoredFilters[3]->getAllowedOperators());

        $this->assertInstanceOf(ByteFilter::class, $restoredFilters[4]);
        $this->assertInstanceOf(ByteProperty::class, $restoredFilters[4]->getProperty());
        $this->assertSame(4, $restoredFilters[4]->getProperty()->getMinLength());

        $this->assertInstanceOf(BinaryFilter::class, $restoredFilters[5]);
        $this->assertInstanceOf(BinaryProperty::class, $restoredFilters[5]->getProperty());
        $this->assertSame(5000, $restoredFilters[5]->getProperty()->getMaxLength());

        $this->assertInstanceOf(IntegerFilter::class, $restoredFilters[6]);
        $this->assertInstanceOf(IntegerProperty::class, $restoredFilters[6]->getProperty());
        $this->assertSame(IntegerFormatEnum::Int32, $restoredFilters[6]->getProperty()->getFormat());
        $this->assertSame(0, $restoredFilters[6]->getProperty()->getMinimumValue());

        $this->assertInstanceOf(FloatFilter::class, $restoredFilters[7]);
        $this->assertInstanceOf(FloatProperty::class, $restoredFilters[7]->getProperty());
        $this->assertSame(FloatFormatEnum::Double, $restoredFilters[7]->getProperty()->getFormat());
        $this->assertEqualsWithDelta(100000.0, $restoredFilters[7]->getProperty()->getMaximumValue(), PHP_FLOAT_EPSILON);
    }

    public function testFilterPropertyHasExactlyOneValidatorAfterRoundTrip(): void
    {
        // Verifies that double-init (once in constructor, once in PropertySerializer::deserialize)
        // remains idempotent and does not produce duplicate validators.
        $filters = [
            new StringFilter(new StringProperty('name', ''), OperatorEnum::Eq),
            new EnumFilter(new EnumProperty('status', '', ['a', 'b']), OperatorEnum::Eq),
            new IntegerFilter(new IntegerProperty('age', ''), OperatorEnum::Gt),
            new FloatFilter(new FloatProperty('score', ''), OperatorEnum::Lt),
            new DateFilter(new DateProperty('dob', ''), OperatorEnum::Eq),
            new DateTimeFilter(new DateTimeProperty('created_at', ''), OperatorEnum::Gt),
            new ByteFilter(new ByteProperty('payload', ''), OperatorEnum::Eq),
            new BinaryFilter(new BinaryProperty('file', ''), OperatorEnum::Eq),
        ];

        $deserialized = $this->serializeAndDeserialize($this->createRouteWithFilters($filters));

        foreach ($deserialized->getFilters() as $filter) {
            $this->assertCount(1, $filter->getProperty()->getValidators());
        }
    }

    public function testEnumFilterStillValidatesAfterRoundTrip(): void
    {
        $property = new EnumProperty('status', '', ['active', 'inactive']);
        $route = $this->createRouteWithFilters([new EnumFilter($property, OperatorEnum::Eq)]);
        $deserialized = $this->serializeAndDeserialize($route);

        /** @var EnumFilter $filter */
        $filter = $deserialized->getFilters()[0];
        $this->assertCount(1, $filter->getProperty()->getValidators());

        // Validator from the deserialized property must reject values outside the enum
        $parameter = new Parameter('status', 'archived', 'archived');
        foreach ($filter->getProperty()->getValidators() as $validator) {
            $result = $validator->validate($parameter);
            $this->assertFalse($result->isSuccess());
        }
    }

    public function testExcludedFromDocumentationRoundTrip(): void
    {
        $route = Route::get('/internal')->excludeFromDocumentation();

        $serialized = RouteJsonSerializer::serialize($route);
        $this->assertTrue($serialized['excludedFromDocumentation']);

        $this->assertTrue($this->serializeAndDeserialize($route)->isExcludedFromDocumentation());
        $this->assertFalse($this->serializeAndDeserialize(Route::get('/users'))->isExcludedFromDocumentation());
    }

    public function testDeserializeCacheEntryWithoutExclusionFlag(): void
    {
        $serialized = RouteJsonSerializer::serialize(Route::get('/users'));
        unset($serialized['excludedFromDocumentation']);

        $deserialized = RouteJsonSerializer::deserialize(json_encode($serialized));

        $this->assertFalse($deserialized->isExcludedFromDocumentation());
    }

    public function testMetadataRoundTripKeepsTheValueTypes(): void
    {
        $route = Route::get('/partners')
            ->metadata('audience', 'partner')
            ->metadata('version', 1)
            ->metadata('legacy_version', '1')
            ->metadata('weight', 1.5)
            ->metadata('beta', false);

        $this->assertSame($route->getMetadata(), $this->serializeAndDeserialize($route)->getMetadata());
    }

    public function testDeserializeCacheEntryWithoutMetadata(): void
    {
        $serialized = RouteJsonSerializer::serialize(Route::get('/users'));
        unset($serialized['metadata']);

        $this->assertSame([], RouteJsonSerializer::deserialize(json_encode($serialized))->getMetadata());
    }

    /**
     * @param FilterInterface[] $filters
     */
    private function createRouteWithFilters(array $filters): Route
    {
        return new Route(
            '/test',
            HttpMethodEnum::Get,
            null,
            null,
            null,
            null,
            null,
            null,
            null,
            $filters
        );
    }

    private function serializeAndDeserialize(Route $route): Route
    {
        $serialized = RouteJsonSerializer::serialize($route);
        $json = json_encode($serialized);

        return RouteJsonSerializer::deserialize($json);
    }
}
