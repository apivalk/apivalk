<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Request\Parameter;

use apivalk\apivalk\Resource\ResourceModeEnum;
use apivalk\apivalk\Documentation\Property\AbstractPropertyCollection;
use apivalk\apivalk\Documentation\Property\AbstractObjectProperty;
use apivalk\apivalk\Http\Request\Parameter\ParameterBag;
use apivalk\apivalk\Documentation\Property\SimpleArrayItemTypeEnum;
use apivalk\apivalk\Documentation\Property\IntegerFormatEnum;
use apivalk\apivalk\Documentation\Property\BooleanProperty;
use apivalk\apivalk\Documentation\ApivalkRequestDocumentation;
use apivalk\apivalk\Documentation\Property\DateProperty;
use apivalk\apivalk\Documentation\Property\DateTimeProperty;
use apivalk\apivalk\Documentation\Property\IntegerProperty;
use apivalk\apivalk\Documentation\Property\SimpleArrayProperty;
use apivalk\apivalk\Documentation\Property\StringProperty;
use apivalk\apivalk\Http\Request\Parameter\ParameterBagFactory;
use apivalk\apivalk\Router\Route\Route;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ParameterBagFactoryTest extends TestCase
{
    public function testCreateHeaderBagKeepsTheUpperCaseUnderscoreKeys(): void
    {
        $bag = ParameterBagFactory::createHeaderBag(
            new ServerRequest('GET', '/', ['X-Test' => 'value', 'Content-Type' => 'application/json'])
        );

        $this->assertSame('value', $bag->X_TEST);
        $this->assertSame('application/json', $bag->CONTENT_TYPE);
    }

    public function testCreateHeaderBagJoinsARepeatedHeader(): void
    {
        $bag = ParameterBagFactory::createHeaderBag(new ServerRequest('GET', '/', ['Accept' => ['text/html', 'application/json']]));

        $this->assertSame('text/html, application/json', $bag->ACCEPT);
    }

    public function testCreateQueryBag(): void
    {
        $doc = new ApivalkRequestDocumentation();
        $doc->addQueryProperty(new StringProperty('name'));
        
        $route = $this->createStub(Route::class);

        // age is not documented
        $bag = ParameterBagFactory::createQueryBag($route, $doc->getQueryProperties(), ['name' => 'John', 'age' => '25']);
        $this->assertEquals('John', $bag->name);
        $this->assertNull($bag->age);
    }

    public function testCreatePathBag(): void
    {
        $doc = new ApivalkRequestDocumentation();
        $doc->addPathProperty(new IntegerProperty('id', '', IntegerFormatEnum::Int32));

        $route = $this->createStub(Route::class);
        $route->method('getUrl')->willReturn('/users/{id}');

        $bag = ParameterBagFactory::createPathBag($route, $doc->getPathProperties(), '/users/123');
        $this->assertEquals(123, $bag->id);
        $this->assertIsInt($bag->id);
    }

    public function testCreatePathBagWithDotInValue(): void
    {
        $doc = new ApivalkRequestDocumentation();
        $doc->addPathProperty(new StringProperty('key', ''));

        $route = $this->createStub(Route::class);
        $route->method('getUrl')->willReturn('/users/{key}');

        $bag = ParameterBagFactory::createPathBag($route, $doc->getPathProperties(), '/users/foo.bar.foo');
        $this->assertEquals('foo.bar.foo', $bag->key);
        $this->assertIsString($bag->key);
    }

    public function testCreateBodyBag(): void
    {
        $doc = new ApivalkRequestDocumentation();
        $doc->addBodyProperty(new StringProperty('name'));
        $doc->addBodyProperty(new IntegerProperty('age', '', IntegerFormatEnum::Int32));

        $bag = ParameterBagFactory::createBodyBag($doc->getBodyProperties(), ['name' => 'Jane', 'age' => '30']);
        $this->assertEquals('Jane', $bag->name);
        $this->assertEquals(30, $bag->age);
        $this->assertIsInt($bag->age);
    }

    /**
     * The body handling apivalk 3 had and 4.0 keeps: the raw body is JSON-decoded whatever the
     * Content-Type says, and parsed form fields win over JSON keys one by one.
     */
    public function testCreateBodyBagDecodesJsonWithoutContentTypeAndLetsFormFieldsWin(): void
    {
        $doc = new ApivalkRequestDocumentation();
        $doc->addBodyProperty(new StringProperty('name'));
        $doc->addBodyProperty(new IntegerProperty('age', '', IntegerFormatEnum::Int32));
        $doc->addBodyProperty(new StringProperty('city'));

        $serverRequest = new ServerRequest('POST', '/', [], '{"name":"Json","age":30,"city":null}')
            ->withParsedBody(['name' => 'Form']);

        $bag = ParameterBagFactory::createBodyBag(
            $doc->getBodyProperties(),
            ParameterBagFactory::readBodyValues($serverRequest)
        );

        $this->assertSame('Form', $bag->name);
        $this->assertSame(30, $bag->age);
        $this->assertFalse($bag->has('city'), 'null values are left out');
    }

    public function testReadBodyValuesIgnoresABodyThatIsNotJson(): void
    {
        $this->assertSame([], ParameterBagFactory::readBodyValues(new ServerRequest('POST', '/', [], 'name=Jane')));
    }

    public function testReadBodyValuesReadsAnAlreadyConsumedBodyFromTheStart(): void
    {
        $serverRequest = new ServerRequest('POST', '/', [], '{"name":"Jane"}');
        $serverRequest->getBody()->getContents();

        $this->assertSame(['name' => 'Jane'], ParameterBagFactory::readBodyValues($serverRequest));
    }

    public function testAnObjectPropertyArrivesAsTheDecodedObject(): void
    {
        $address = new class('address') extends AbstractObjectProperty {
            public function getPropertyCollection(): AbstractPropertyCollection
            {
                return new class(ResourceModeEnum::View) extends AbstractPropertyCollection {
                    public function __construct(ResourceModeEnum $mode)
                    {
                    }
                };
            }

            public function toArray(): array
            {
                return [];
            }
        };

        $bag = ParameterBagFactory::createBodyBag([$address], ['address' => ['city' => 'Berlin']]);

        $this->assertSame(['city' => 'Berlin'], $bag->address);
    }

    public function testAValueOfTheWrongShapeIsLeftToTheValidatorInsteadOfFailingTheCast(): void
    {
        // a number for a date and a list for a string: both reach validation, which answers 422
        $bag = ParameterBagFactory::createBodyBag(
            [new DateProperty('start_date'), new StringProperty('title')],
            ['start_date' => 20260101, 'title' => ['x']]
        );

        $this->assertNull($bag->start_date);
        $this->assertNull($bag->title);
        $this->assertSame(20260101, $bag->get('start_date')?->getRawValue());
    }

    public function testReadBodyValuesLeavesTheBodyReadableForMiddleware(): void
    {
        $serverRequest = new ServerRequest('POST', '/', [], '{"name":"Jane"}');

        (void)ParameterBagFactory::readBodyValues($serverRequest);

        // e.g. a webhook signature check over the raw body
        $this->assertSame('{"name":"Jane"}', $serverRequest->getBody()->getContents());
    }

    public function testCreatePathBagWithUnderscoreParam(): void
    {
        $doc = new ApivalkRequestDocumentation();
        $doc->addPathProperty(new StringProperty('animal_uuid', 'UUID'));

        $route = $this->createStub(Route::class);
        $route->method('getUrl')->willReturn('/animals/{animal_uuid}');

        $bag = ParameterBagFactory::createPathBag($route, $doc->getPathProperties(), '/animals/abc-123');
        $this->assertEquals('abc-123', $bag->animal_uuid);
    }

    public function testTypeCastValue(): void
    {
        $prop = new IntegerProperty('test', '', IntegerFormatEnum::Int32);
        $this->assertEquals(123, ParameterBagFactory::typeCastValueByProperty('123', $prop));

        $prop = new BooleanProperty('test', '', false);
        $this->assertTrue(ParameterBagFactory::typeCastValueByProperty('1', $prop));
        
        $prop = new StringProperty('test');
        $this->assertEquals('123', ParameterBagFactory::typeCastValueByProperty(123, $prop));
    }

    /**
     * A plain (bool) cast reads the query string "false" as true and leaves the boolean
     * validators nothing to reject, since true is a valid boolean.
     */
    public function testTypeCastBooleanReadsWireValuesAndNullsUnparseableInput(): void
    {
        $prop = new BooleanProperty('test', '', false);

        $this->assertTrue(ParameterBagFactory::typeCastValueByProperty('true', $prop));
        $this->assertTrue(ParameterBagFactory::typeCastValueByProperty('1', $prop));
        $this->assertTrue(ParameterBagFactory::typeCastValueByProperty(true, $prop));

        $this->assertFalse(ParameterBagFactory::typeCastValueByProperty('false', $prop));
        $this->assertFalse(ParameterBagFactory::typeCastValueByProperty('0', $prop));
        $this->assertFalse(ParameterBagFactory::typeCastValueByProperty(false, $prop));

        $this->assertNull(ParameterBagFactory::typeCastValueByProperty('schwurbel', $prop));
        $this->assertNull(ParameterBagFactory::typeCastValueByProperty(2, $prop));
    }

    public function testTypeCastSimpleArrayNullsUnparseableBooleanItems(): void
    {
        $boolProp = new SimpleArrayProperty('flags', '', SimpleArrayItemTypeEnum::Bool);

        $this->assertSame(
            [true, false, null],
            ParameterBagFactory::typeCastValueByProperty(['true', 'false', 'schwurbel'], $boolProp)
        );
    }

    public function testTypeCastSimpleArrayCastsElementsToItemType(): void
    {
        $intProp = new SimpleArrayProperty('ids', '', SimpleArrayItemTypeEnum::Int);
        $this->assertSame([1, 2, 3], ParameterBagFactory::typeCastValueByProperty(['1', '2', '3'], $intProp));

        $numberProp = new SimpleArrayProperty('prices', '', SimpleArrayItemTypeEnum::Number);
        $this->assertSame([1.5, 2.0], ParameterBagFactory::typeCastValueByProperty(['1.5', 2], $numberProp));

        $stringProp = new SimpleArrayProperty('codes', '', SimpleArrayItemTypeEnum::String);
        $this->assertSame(['1', '2'], ParameterBagFactory::typeCastValueByProperty([1, 2], $stringProp));
    }

    public function testTypeCastSimpleArrayDecodesJsonString(): void
    {
        $intProp = new SimpleArrayProperty('ids', '', SimpleArrayItemTypeEnum::Int);
        $this->assertSame([1, 2, 3], ParameterBagFactory::typeCastValueByProperty('[1, 2, 3]', $intProp));
    }

    public function testTypeCastSimpleArrayReturnsNullForNonArray(): void
    {
        $intProp = new SimpleArrayProperty('ids', '', SimpleArrayItemTypeEnum::Int);
        $this->assertNull(ParameterBagFactory::typeCastValueByProperty('not-an-array', $intProp));
    }

    public function testTypeCastDateTimeValue(): void
    {
        $dateProp = new DateProperty('test');
        $result = ParameterBagFactory::typeCastValueByProperty('2023-12-20', $dateProp);
        $this->assertInstanceOf(\DateTimeImmutable::class, $result);
        $this->assertSame('2023-12-20', $result->format('Y-m-d'));

        $dateTimeProp = new DateTimeProperty('test');
        $result = ParameterBagFactory::typeCastValueByProperty('2023-12-20T14:00:00+00:00', $dateTimeProp);
        $this->assertInstanceOf(\DateTimeImmutable::class, $result);
        $this->assertSame('2023-12-20T14:00:00+00:00', $result->format(\DateTime::ATOM));
    }

    public function testTypeCastDateTimeKeepsTheClientOffsetWithoutATimezone(): void
    {
        $result = ParameterBagFactory::typeCastValueByProperty('2026-11-01T11:00:00+01:00', new DateTimeProperty('test'));

        $this->assertInstanceOf(\DateTimeImmutable::class, $result);
        $this->assertSame('2026-11-01T11:00:00+01:00', $result->format(\DateTimeInterface::RFC3339));
        $this->assertSame('+01:00', $result->getTimezone()->getName());
    }

    public function testTypeCastDateTimeConvertsDifferentOffsetsOfOneInstantToTheSameValue(): void
    {
        $timezone = new \DateTimeZone('Europe/Berlin');
        $property = new DateTimeProperty('test');

        $zulu = ParameterBagFactory::typeCastValueByProperty('2026-11-01T10:00:00Z', $property, $timezone);
        $offset = ParameterBagFactory::typeCastValueByProperty('2026-11-01T11:00:00+01:00', $property, $timezone);

        $this->assertInstanceOf(\DateTimeImmutable::class, $zulu);
        $this->assertInstanceOf(\DateTimeImmutable::class, $offset);
        $this->assertSame('Europe/Berlin', $zulu->getTimezone()->getName());
        $this->assertSame('Europe/Berlin', $offset->getTimezone()->getName());
        $this->assertSame('2026-11-01T11:00:00+01:00', $zulu->format(\DateTimeInterface::RFC3339));
        $this->assertSame('2026-11-01T11:00:00+01:00', $offset->format(\DateTimeInterface::RFC3339));
    }

    /**
     * @return \Iterator<string, array{string, string}>
     */
    public static function dstTransitions(): \Iterator
    {
        yield 'summer time' => ['2026-07-01T10:00:00Z', '2026-07-01T12:00:00+02:00'];
        yield 'winter time' => ['2026-01-15T10:00:00Z', '2026-01-15T11:00:00+01:00'];
        yield 'repeated hour, first pass' => ['2026-10-25T00:30:00Z', '2026-10-25T02:30:00+02:00'];
        yield 'repeated hour, second pass' => ['2026-10-25T01:30:00Z', '2026-10-25T02:30:00+01:00'];
    }

    #[DataProvider('dstTransitions')]
    public function testTypeCastDateTimeUsesTheOffsetValidAtThatInstant(string $input, string $expected): void
    {
        $result = ParameterBagFactory::typeCastValueByProperty(
            $input,
            new DateTimeProperty('test'),
            new \DateTimeZone('Europe/Berlin')
        );

        $this->assertInstanceOf(\DateTimeImmutable::class, $result);
        $this->assertSame($expected, $result->format(\DateTimeInterface::RFC3339));
    }

    public function testTypeCastDateIgnoresTheTimezoneSoTheDayStaysTheSame(): void
    {
        $result = ParameterBagFactory::typeCastValueByProperty(
            '2026-11-01',
            new DateProperty('test'),
            new \DateTimeZone('America/Los_Angeles')
        );

        $this->assertInstanceOf(\DateTimeImmutable::class, $result);
        $this->assertSame('2026-11-01', $result->format('Y-m-d'));
    }

    public function testTypeCastDateTimeReturnsNullForAnUnparseableValueWithATimezone(): void
    {
        $this->assertNull(ParameterBagFactory::typeCastValueByProperty(
            'not-a-date',
            new DateTimeProperty('test'),
            new \DateTimeZone('Europe/Berlin')
        ));
    }

    public function testCreateBodyBagConvertsDateTimeValuesToTheTimezone(): void
    {
        $bag = ParameterBagFactory::createBodyBag(
            [new DateTimeProperty('starts_at')],
            ['starts_at' => '2026-11-01T10:00:00Z'],
            new \DateTimeZone('Europe/Berlin')
        );

        $this->assertSame('2026-11-01T11:00:00+01:00', $bag->starts_at->format(\DateTimeInterface::RFC3339));
        $this->assertSame('2026-11-01T10:00:00Z', $bag->get('starts_at')->getRawValue());
    }

    public function testCreateQueryBagConvertsDateTimeValuesToTheTimezone(): void
    {
        $bag = ParameterBagFactory::createQueryBag(
            Route::get('/events'),
            ['from' => new DateTimeProperty('from')],
            ['from' => '2026-11-01T10:00:00Z'],
            new \DateTimeZone('Europe/Berlin')
        );

        $this->assertSame('2026-11-01T11:00:00+01:00', $bag->from->format(\DateTimeInterface::RFC3339));
    }
}
