<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Router;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Cache\CacheInterface;
use apivalk\apivalk\Cache\CacheItem;
use apivalk\apivalk\Http\Controller\AbstractApivalkController;
use apivalk\apivalk\Http\Request\ApivalkRequestInterface;
use apivalk\apivalk\Http\Response\AbstractApivalkResponse;
use apivalk\apivalk\Router\AbstractRouter;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Router\Route\RouteCacheFactory;
use apivalk\apivalk\Util\ClassLocator;
use PHPUnit\Framework\TestCase;

abstract class AbstractIntermediateStubController extends AbstractApivalkController
{
}

final class RouteCacheFactoryTest extends TestCase
{
    public function testBuildCache(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $classLocator = $this->createStub(ClassLocator::class);
        
        // Return null for initial check to force build
        $cache->expects($this->atLeastOnce())->method('get')->with(AbstractRouter::CACHE_INDEX_KEY)->willReturn(null);
        
        $controllerClass = (new class extends AbstractApivalkController {
            public static function getRoute(): Route { return new Route('/test', HttpMethodEnum::Get); }
            public function __invoke(ApivalkRequestInterface $request): AbstractApivalkResponse {
                return $this->createStub(AbstractApivalkResponse::class);
            }
        })::class;

        $classLocator->method('find')->willReturn([
            ['className' => $controllerClass, 'path' => 'path/to/controller.php']
        ]);

        $router = $this->createStub(AbstractRouter::class);
        
        $router->method('getCache')->willReturn($cache);
        $router->method('getClassLocator')->willReturn($classLocator);

        // Expect cache sets
        $cache->expects($this->atLeastOnce())->method('set')->willReturn(true);
        // clear() must never run: it is non-atomic and wipes route files a concurrent process relies on.
        $cache->expects($this->never())->method('clear');

        $factory = new RouteCacheFactory($router);
        $factory->build();
    }

    public function testBuildCacheGivesRouteEntriesLongerLifetimeThanIndex(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $classLocator = $this->createStub(ClassLocator::class);

        $cache->expects($this->atLeastOnce())->method('get')->with(AbstractRouter::CACHE_INDEX_KEY)->willReturn(null);
        $cache->method('getDefaultCacheLifetime')->willReturn(600);

        $controllerClass = (new class extends AbstractApivalkController {
            public static function getRoute(): Route { return new Route('/test', HttpMethodEnum::Get); }
            public function __invoke(ApivalkRequestInterface $request): AbstractApivalkResponse {
                return $this->createStub(AbstractApivalkResponse::class);
            }
        })::class;

        $classLocator->method('find')->willReturn([
            ['className' => $controllerClass, 'path' => 'path/to/controller.php']
        ]);

        $router = $this->createStub(AbstractRouter::class);
        $router->method('getCache')->willReturn($cache);
        $router->method('getClassLocator')->willReturn($classLocator);

        $ttlByKey = [];
        $cache->method('set')->willReturnCallback(function (CacheItem $item) use (&$ttlByKey): true {
            $ttlByKey[$item->getKey()] = $item->getTtl();
            return true;
        });

        $factory = new RouteCacheFactory($router);
        $factory->build();

        $indexTtl = $ttlByKey[AbstractRouter::CACHE_INDEX_KEY];
        unset($ttlByKey[AbstractRouter::CACHE_INDEX_KEY]);

        $this->assertNotEmpty($ttlByKey, 'expected at least one route entry to be cached');
        foreach ($ttlByKey as $key => $routeTtl) {
            $this->assertGreaterThan(
                $indexTtl,
                $routeTtl,
                \sprintf('route entry "%s" must outlive the index so an expired index rebuilds before routes vanish', $key)
            );
        }
    }

    public function testBuildCacheSkipsAbstractControllerSubclasses(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $classLocator = $this->createStub(ClassLocator::class);

        $cache->expects($this->atLeastOnce())->method('get')->with(AbstractRouter::CACHE_INDEX_KEY)->willReturn(null);

        $classLocator->method('find')->willReturn([
            ['className' => AbstractIntermediateStubController::class, 'path' => 'path/to/abstract.php'],
        ]);

        $router = $this->createStub(AbstractRouter::class);
        $router->method('getCache')->willReturn($cache);
        $router->method('getClassLocator')->willReturn($classLocator);

        $cache->expects($this->never())->method('clear');
        // Only the index entry is written; no per-route cache entry for the abstract class.
        $cache->expects($this->once())->method('set')->willReturn(true);

        $factory = new RouteCacheFactory($router);
        $factory->build();
    }

    public function testACacheThatCannotBeWrittenStopsTheBuild(): void
    {
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('get')->willReturn(null);
        $cache->method('set')->willReturn(false);
        $classLocator = $this->createStub(ClassLocator::class);
        $classLocator->method('find')->willReturn([]);

        $router = $this->createStub(AbstractRouter::class);
        $router->method('getCache')->willReturn($cache);
        $router->method('getClassLocator')->willReturn($classLocator);

        // otherwise every request rebuilds the index and answers 404
        $this->expectExceptionMessageIsOrContains(
            \sprintf('The route cache could not write "%s"', AbstractRouter::CACHE_INDEX_KEY)
        );

        new RouteCacheFactory($router)->build();
    }

    public function testBuildCacheSkipsIfAlreadyExists(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cacheItem = new CacheItem(AbstractRouter::CACHE_INDEX_KEY, '[]');
        $cache->expects($this->atLeastOnce())->method('get')->with(AbstractRouter::CACHE_INDEX_KEY)->willReturn($cacheItem);
        
        $router = $this->createStub(AbstractRouter::class);
        $router->method('getCache')->willReturn($cache);

        $cache->expects($this->never())->method('clear');
        $cache->expects($this->never())->method('set');

        $factory = new RouteCacheFactory($router);
        $factory->build();
    }
}
