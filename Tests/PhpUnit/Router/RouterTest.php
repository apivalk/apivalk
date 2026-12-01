<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Router;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use PHPUnit\Framework\MockObject\Stub;
use apivalk\apivalk\Apivalk;
use apivalk\apivalk\Cache\CacheInterface;
use apivalk\apivalk\Cache\CacheItem;
use apivalk\apivalk\Cache\FilesystemCache;
use apivalk\apivalk\Http\Controller\AbstractApivalkController;
use apivalk\apivalk\Http\Controller\ApivalkControllerFactoryInterface;
use apivalk\apivalk\Http\Request\ApivalkRequestInterface;
use apivalk\apivalk\Http\Response\AbstractApivalkResponse;
use apivalk\apivalk\Http\Response\MethodNotAllowedApivalkResponse;
use apivalk\apivalk\Http\Response\NotFoundApivalkResponse;
use apivalk\apivalk\Middleware\MiddlewareStack;
use apivalk\apivalk\Router\AbstractRouter;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Router\Route\RouteJsonSerializer;
use apivalk\apivalk\Router\Route\RouteRegexFactory;
use apivalk\apivalk\Router\Router;
use apivalk\apivalk\Util\ClassLocator;
use Nyholm\Psr7\ServerRequest;
use apivalk\apivalk\Router\RouteMatch;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    private Stub&CacheInterface $cache;
    private Stub&ClassLocator $classLocator;

    protected function setUp(): void
    {
        $this->cache = $this->createStub(CacheInterface::class);
        $this->classLocator = $this->createStub(ClassLocator::class);

        // Stub Cache to avoid building cache in constructor
        $this->cache->method('get')
            ->willReturn(new CacheItem(AbstractRouter::CACHE_INDEX_KEY, '[]'));
    }

    public function testMatchNotFound(): void
    {
        $router = new Router($this->classLocator, $this->cache);
        $response = $router->match(new ServerRequest('GET', '/not-found'));

        $this->assertInstanceOf(NotFoundApivalkResponse::class, $response);
    }

    public function testMatchMethodNotAllowed(): void
    {
        $route = new Route('/test', HttpMethodEnum::Get);
        $controllerClass = 'TestController';

        $indexData = [
            [
                'regex' => RouteRegexFactory::build($route),
                'method' => 'GET',
                'key' => 'route_key',
                'controllerClass' => $controllerClass
            ]
        ];

        $cache = $this->createStub(CacheInterface::class);
        $cache->method('get')->willReturnCallback(function (string $key) use ($indexData, $route): ?CacheItem {
            if ($key === AbstractRouter::CACHE_INDEX_KEY) {
                return new CacheItem(AbstractRouter::CACHE_INDEX_KEY, json_encode($indexData));
            }
            if ($key === 'route_key') {
                return new CacheItem('route_key', json_encode(RouteJsonSerializer::serialize($route)));
            }
            return null;
        });


        $router = new Router($this->classLocator, $cache);
        $response = $router->match(new ServerRequest('POST', '/test'));

        $this->assertInstanceOf(MethodNotAllowedApivalkResponse::class, $response);
        // RFC 9110 section 15.5.6: a 405 names the methods the resource supports.
        $this->assertSame(['Allow' => 'GET'], $response->getHeaders());
    }

    public function testMatchReturnsTheCachedRouteAndItsController(): void
    {
        $route = new Route('/test', HttpMethodEnum::Get);

        // Use a concrete controller class for mocking since static methods are hard to mock in PHPUnit 7
        if (!class_exists('TestControllerForRouterTest')) {
            eval(
            '
                class TestRequestForRouterTest extends apivalk\apivalk\Http\Request\AbstractApivalkRequest {
                    public static function getDocumentation(): apivalk\apivalk\Documentation\ApivalkRequestDocumentation {
                        return new apivalk\apivalk\Documentation\ApivalkRequestDocumentation();
                    }
                }

                class TestControllerForRouterTest extends apivalk\apivalk\Http\Controller\AbstractApivalkController {
                public function __invoke(\apivalk\apivalk\Http\Request\ApivalkRequestInterface $request): \apivalk\apivalk\Http\Response\AbstractApivalkResponse { return new apivalk\apivalk\Http\Response\NotFoundApivalkResponse(); }
                public static function getRoute(): \apivalk\apivalk\Router\Route\Route { return new \apivalk\apivalk\Router\Route\Route("/", ' . HttpMethodEnum::class . '::Get); }
            }'
            );
        }
        $controllerClass = 'TestControllerForRouterTest';

        $indexData = [
            [
                'regex' => RouteRegexFactory::build($route),
                'method' => 'GET',
                'key' => 'route_key',
                'controllerClass' => $controllerClass
            ]
        ];

        $cache = $this->createStub(CacheInterface::class);
        $cache->method('get')->willReturnCallback(function (string $key) use ($indexData, $route): ?CacheItem {
            if ($key === AbstractRouter::CACHE_INDEX_KEY) {
                return new CacheItem(AbstractRouter::CACHE_INDEX_KEY, json_encode($indexData));
            }
            if ($key === 'route_key') {
                return new CacheItem('route_key', json_encode(RouteJsonSerializer::serialize($route)));
            }
            return null;
        });

        // Building the controller is the dispatch handler's job, matching never does it.

        $router = new Router($this->classLocator, $cache);

        $match = $router->match(new ServerRequest('GET', '/test'));

        $this->assertInstanceOf(RouteMatch::class, $match);
        $this->assertSame($controllerClass, $match->controllerClass);
        $this->assertSame($route->getUrl(), $match->route->getUrl());
    }

    public function testMatchAcceptsADotInAPathParameter(): void
    {
        $route = new Route('/test/{path_property}', HttpMethodEnum::Get);

        // Use a concrete controller class for mocking since static methods are hard to mock in PHPUnit 7
        if (!class_exists('TestControllerForRouterTest')) {
            eval(
            '
                class TestRequestForRouterTest extends apivalk\apivalk\Http\Request\AbstractApivalkRequest {
                    public static function getDocumentation(): apivalk\apivalk\Documentation\ApivalkRequestDocumentation {
                        return new apivalk\apivalk\Documentation\ApivalkRequestDocumentation();
                    }
                }

                class TestControllerForRouterTest extends apivalk\apivalk\Http\Controller\AbstractApivalkController {
                public function __invoke(\apivalk\apivalk\Http\Request\ApivalkRequestInterface $request): \apivalk\apivalk\Http\Response\AbstractApivalkResponse { return new apivalk\apivalk\Http\Response\NotFoundApivalkResponse(); }
                public static function getRoute(): \apivalk\apivalk\Router\Route\Route { return new \apivalk\apivalk\Router\Route\Route("/", ' . HttpMethodEnum::class . '::Get); }
            }'
            );
        }
        $controllerClass = 'TestControllerForRouterTest';

        $indexData = [
            [
                'regex' => RouteRegexFactory::build($route),
                'method' => 'GET',
                'key' => 'route_key',
                'controllerClass' => $controllerClass
            ]
        ];

        $cache = $this->createStub(CacheInterface::class);
        $cache->method('get')->willReturnCallback(function (string $key) use ($indexData, $route): ?CacheItem {
            if ($key === AbstractRouter::CACHE_INDEX_KEY) {
                return new CacheItem(AbstractRouter::CACHE_INDEX_KEY, json_encode($indexData));
            }
            if ($key === 'route_key') {
                return new CacheItem('route_key', json_encode(RouteJsonSerializer::serialize($route)));
            }
            return null;
        });

        // Building the controller is the dispatch handler's job, matching never does it.

        $router = new Router($this->classLocator, $cache);

        $match = $router->match(new ServerRequest('GET', '/test/foo.bar.foo'));

        $this->assertInstanceOf(RouteMatch::class, $match);
        $this->assertSame($controllerClass, $match->controllerClass);
        $this->assertSame($route->getUrl(), $match->route->getUrl());
    }

    public function testGetRoutes(): void
    {
        $route = new Route('/test', HttpMethodEnum::Get);
        $controllerClass = 'TestController';

        $indexData = [
            [
                'regex' => RouteRegexFactory::build($route),
                'method' => 'GET',
                'key' => 'route_key',
                'controllerClass' => $controllerClass
            ]
        ];

        $cache = $this->createStub(CacheInterface::class);
        $cache->method('get')->willReturnCallback(static function (string $key) use ($indexData, $route): ?CacheItem {
            if ($key === AbstractRouter::CACHE_INDEX_KEY) {
                return new CacheItem(AbstractRouter::CACHE_INDEX_KEY, json_encode($indexData));
            }
            if ($key === 'route_key') {
                return new CacheItem('route_key', json_encode(RouteJsonSerializer::serialize($route)));
            }
            return null;
        });

        $router = new Router($this->classLocator, $cache);
        $routes = $router->getRoutes();

        $this->assertCount(1, $routes);
        $this->assertEquals($route->getUrl(), $routes[0]['route']->getUrl());
        $this->assertEquals($controllerClass, $routes[0]['controllerClass']);
    }

    public function testGetRoutesRebuildsExpiredIndex(): void
    {
        $controllerClass = (new class extends AbstractApivalkController {
            public static function getRoute(): Route { return new Route('/test', HttpMethodEnum::Get); }
            public function __invoke(ApivalkRequestInterface $request): NotFoundApivalkResponse {
                return new NotFoundApivalkResponse();
            }
        })::class;
        $this->classLocator->method('find')->willReturn([
            ['className' => $controllerClass, 'path' => 'path/to/controller.php']
        ]);

        $cache = new FilesystemCache(sys_get_temp_dir() . '/apivalk_router_test_' . uniqid('', true));
        $router = new Router($this->classLocator, $cache);

        // Simulates the index expiring during the router's lifetime.
        $cache->delete(AbstractRouter::CACHE_INDEX_KEY);

        $routes = $router->getRoutes();

        $this->assertCount(1, $routes);
        $this->assertEquals('/test', $routes[0]['route']->getUrl());
        $this->assertInstanceOf(CacheItem::class, $cache->get(AbstractRouter::CACHE_INDEX_KEY));

        $cache->clear();
    }

    public function testRouteMetadataSurvivesTheCachedRouteIndex(): void
    {
        $controllerClass = (new class extends AbstractApivalkController {
            public static function getRoute(): Route
            {
                return Route::get('/partners')
                    ->metadata('audience', 'partner')
                    ->metadata('version', 1)
                    ->metadata('weight', 2.0);
            }

            public function __invoke(ApivalkRequestInterface $request): NotFoundApivalkResponse
            {
                return new NotFoundApivalkResponse();
            }
        })::class;
        $this->classLocator->method('find')->willReturn([
            ['className' => $controllerClass, 'path' => 'path/to/controller.php']
        ]);
        $cache = new FilesystemCache(sys_get_temp_dir() . '/apivalk_router_test_' . uniqid('', true));
        new Router($this->classLocator, $cache);

        // A second router has no in-memory route and reads the index the first one wrote.
        $routes = new Router($this->classLocator, $cache)->getRoutes();
        $match = new Router($this->classLocator, $cache)->match(new ServerRequest('GET', '/partners'));
        $cache->clear();

        $expected = ['audience' => 'partner', 'version' => 1, 'weight' => 2.0];
        $this->assertSame($expected, $routes[0]['route']->getMetadata());
        $this->assertInstanceOf(RouteMatch::class, $match);
        $this->assertSame($expected, $match->route->getMetadata());
    }

    public function testAWarmRouteIndexIsServedFromMemory(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        // once in the constructor, once for the first match, then from memory
        $cache->expects($this->exactly(2))
            ->method('get')
            ->willReturn(new CacheItem(AbstractRouter::CACHE_INDEX_KEY, '[]', 600));
        $router = new Router($this->classLocator, $cache);

        $router->match(new ServerRequest('GET', '/a'));
        $router->match(new ServerRequest('GET', '/b'));
    }

    /** A long-running worker would otherwise serve a stale route index forever. */
    public function testAnExpiredRouteIndexIsReadFromTheCacheAgain(): void
    {
        $expiredIndex = new CacheItem(AbstractRouter::CACHE_INDEX_KEY, '[]', 60, new \DateTimeImmutable('-2 minutes'));
        $cache = $this->createMock(CacheInterface::class);
        $cache->expects($this->exactly(3))->method('get')->willReturn($expiredIndex);
        $router = new Router($this->classLocator, $cache);

        $router->match(new ServerRequest('GET', '/a'));
        $router->match(new ServerRequest('GET', '/b'));
    }

    public function testAControllerFactoryPassedThe3xWayFailsLoudly(): void
    {
        $this->expectException(\ArgumentCountError::class);
        $this->expectExceptionMessageIsOrContains('ApivalkConfiguration::setControllerFactory()');

        // the 3.x call this guards against
        new Router($this->classLocator, $this->cache, $this->createStub(ApivalkControllerFactoryInterface::class));
    }
}
