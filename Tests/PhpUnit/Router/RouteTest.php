<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Router;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Documentation\OpenAPI\Object\TagObject;
use apivalk\apivalk\Documentation\Property\IntegerProperty;
use apivalk\apivalk\Documentation\Property\StringProperty;
use apivalk\apivalk\Router\RateLimit\IpRateLimit;
use apivalk\apivalk\Router\Route\Filter\OperatorEnum;
use apivalk\apivalk\Router\Route\Filter\StringFilter;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Router\Route\RouteJsonSerializer;
use apivalk\apivalk\Security\RouteAuthorization;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RouteTest extends TestCase
{
    public function testGetters(): void
    {
        $method = HttpMethodEnum::Get;
        $tag = new TagObject('user');
        $security = new RouteAuthorization('Bearer');

        $route = new Route('/users', $method, 'Description', null, [$tag], $security);

        $this->assertSame('/users', $route->getUrl());
        $this->assertSame($method, $route->getMethod());
        $this->assertSame('Description', $route->getDescription());
        $this->assertEquals([$tag], $route->getTags());
        $this->assertSame($security, $route->getRouteAuthorization());
    }

    public function testFluentBuilderApi(): void
    {
        $getRoute = new Route('/users', HttpMethodEnum::Get, 'Description', 's');
        $this->assertEquals($getRoute, Route::get('/users')->summary('s')->description('Description'));

        $getRoute = new Route('/users', HttpMethodEnum::Get);
        $this->assertEquals($getRoute, Route::get('/users'));

        $postRoute = new Route(
            '/cr/{d}',
            HttpMethodEnum::Post,
            'Nice',
            null,
            [new TagObject('abc')],
            new RouteAuthorization('api', ['test'], ['test:read']),
            new IpRateLimit('test', 20, 5)
        );
        $this->assertEquals(
            $postRoute,
            Route::post('/cr/{d}')
                ->description('Nice')
                ->tags([new TagObject('abc')])
                ->rateLimit(new IpRateLimit('test', 20, 5))
                ->routeAuthorization(new RouteAuthorization('api', ['test'], ['test:read']))
        );
    }

    public function testPathProperty(): void
    {
        $route = Route::get('/users/{id}')->pathProperty(new IntegerProperty('id', 'ID'));

        $this->assertCount(1, $route->getPathProperties());
        $this->assertArrayHasKey('id', $route->getPathProperties());

        $route2 = Route::get('/orgs/{org}/users/{user}')
            ->pathProperty(new StringProperty('org', 'Org'))
            ->pathProperty(new IntegerProperty('user', 'User'));

        $this->assertCount(2, $route2->getPathProperties());
        $this->assertArrayHasKey('org', $route2->getPathProperties());
        $this->assertArrayHasKey('user', $route2->getPathProperties());
    }

    public function testFilterNamedPageSizeIsRejectedAsReserved(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Filter field "page_size" collides with the reserved query parameter');

        Route::get('/users')->filtering([new StringFilter(new StringProperty('page_size'), OperatorEnum::Eq)]);
    }

    public function testExcludeFromDocumentation(): void
    {
        $this->assertFalse(Route::get('/users')->isExcludedFromDocumentation());
        $this->assertTrue(Route::get('/internal')->excludeFromDocumentation()->isExcludedFromDocumentation());
    }

    public function testMetadataIsEmptyByDefault(): void
    {
        $this->assertSame([], Route::get('/users')->getMetadata());
    }

    public function testMetadataKeepsEveryPairWithItsType(): void
    {
        $route = Route::get('/partners')
            ->metadata('audience', 'partner')
            ->metadata('version', 1)
            ->metadata('weight', 1.5)
            ->metadata('beta', false);

        $this->assertSame(
            ['audience' => 'partner', 'version' => 1, 'weight' => 1.5, 'beta' => false],
            $route->getMetadata()
        );
    }

    public function testSettingAMetadataKeyTwiceOverwritesIt(): void
    {
        $route = Route::get('/partners')->metadata('audience', 'partner')->metadata('audience', 'internal');

        $this->assertSame(['audience' => 'internal'], $route->getMetadata());
    }

    public function testEmptyMetadataKeyIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Route::get('/partners')->metadata('', 'partner');
    }

    /**
     * @return \Iterator<string, array{string}>
     */
    public static function numericMetadataKeyProvider(): \Iterator
    {
        yield 'zero' => ['0'];
        yield 'positive integer' => ['7'];
        yield 'negative integer' => ['-3'];
    }

    #[DataProvider('numericMetadataKeyProvider')]
    public function testNumericMetadataKeyIsRejectedBecausePhpWouldStoreItAsInt(string $key): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('Route metadata key "%s" is numeric', $key));

        Route::get('/partners')->metadata($key, 'partner');
    }

    public function testNumericLookingMetadataKeyThatStaysAStringIsAccepted(): void
    {
        $route = Route::get('/partners')
            ->metadata('07', 'a')
            ->metadata('-0', 'b')
            ->metadata('1.5', 'c')
            ->metadata('v2', 'd');

        $this->assertSame(['07' => 'a', '-0' => 'b', '1.5' => 'c', 'v2' => 'd'], $route->getMetadata());
    }

    public function testPathPropertyJsonRoundTrip(): void
    {
        $route = Route::get('/sessions/{session_uuid}')
            ->pathProperty(new StringProperty('session_uuid', 'Session UUID'));

        $json = json_encode(RouteJsonSerializer::serialize($route));
        $this->assertIsString($json);

        $restored = RouteJsonSerializer::deserialize($json);

        $this->assertCount(1, $restored->getPathProperties());
        $this->assertArrayHasKey('session_uuid', $restored->getPathProperties());
        $this->assertEquals('session_uuid', $restored->getPathProperties()['session_uuid']->getPropertyName());
    }

    public function testJsonSerialization(): void
    {
        $method = HttpMethodEnum::Get;
        $tag = new TagObject('user', 'User tag');
        $security = new RouteAuthorization('Bearer', ['read']);

        $route = new Route('/users', $method, 'Desc', null, [$tag], $security);

        $json = json_encode(RouteJsonSerializer::serialize($route));
        $this->assertIsString($json);

        $newRoute = RouteJsonSerializer::deserialize($json);

        $this->assertSame('/users', $newRoute->getUrl());
        $this->assertSame('GET', $newRoute->getMethod()->value);
        $this->assertSame('Desc', $newRoute->getDescription());
        $this->assertCount(1, $newRoute->getTags());
        $this->assertEquals('user', $newRoute->getTags()[0]->getName());
        $this->assertInstanceOf(RouteAuthorization::class, $newRoute->getRouteAuthorization());
        $this->assertSame('Bearer', $newRoute->getRouteAuthorization()->getSecuritySchemeName());
        $this->assertEquals('read', $newRoute->getRouteAuthorization()->getRequiredScopes()[0]);
    }
}
