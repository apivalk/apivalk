<?php

declare(strict_types=1);

namespace apivalk\apivalk\Router\Route;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Cache\CacheInterface;
use apivalk\apivalk\Cache\CacheItem;
use apivalk\apivalk\Http\Controller\AbstractApivalkController;
use apivalk\apivalk\Http\Request\RequestClassResolver;
use apivalk\apivalk\Router\AbstractRouter;

class RouteCacheFactory
{
    /**
     * Route entries live longer than the index so that an expired index always triggers a
     * rebuild while its route files are still present, avoiding a window where the index
     * references already-expired route files.
     */
    private const int ROUTE_CACHE_LIFETIME_BUFFER = 60;

    public function __construct(private readonly AbstractRouter $abstractRouter)
    {
    }

    public function build(): void
    {
        $cache = $this->abstractRouter->getCache();

        $cacheIndex = $cache->get(AbstractRouter::CACHE_INDEX_KEY);
        if ($cacheIndex instanceof CacheItem) {
            return;
        }

        $cacheIndex = [];

        $classesInNamespace = $this->abstractRouter->getClassLocator()->find();

        foreach ($classesInNamespace as $class) {
            /** @var class-string<AbstractApivalkController> $className */
            $className = $class['className'];

            if (!is_subclass_of($className, AbstractApivalkController::class)) {
                continue;
            }

            if (new \ReflectionClass($className)->isAbstract()) {
                continue;
            }

            // AbstractApivalkController cannot declare __invoke() abstractly without pinning
            // every controller to the interface parameter, so the contract is checked here.
            if (!method_exists($className, '__invoke')) {
                throw new \LogicException(\sprintf(
                    'Controller "%s" has no __invoke() method.',
                    $className
                ));
            }

            // Its signature carries the request class, so an unusable one surfaces while the index
            // is built rather than on the first request that happens to hit this route.
            (void)RequestClassResolver::resolve($className);

            $route = $className::getRoute();

            $routeCacheKey = $this->getRouteCacheKey($route);

            $this->store($cache, new CacheItem(
                $routeCacheKey,
                // Without the zero fraction, a float like 2.0 comes back from the cache as int 2.
                json_encode(RouteJsonSerializer::serialize($route), JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION),
                $cache->getDefaultCacheLifetime() + self::ROUTE_CACHE_LIFETIME_BUFFER
            ));

            $cacheIndex[] = [
                'regex' => RouteRegexFactory::build($route),
                'method' => $route->getMethod()->value,
                'key' => $routeCacheKey,
                'controllerClass' => $className,
            ];

            if ($route->isQueryEnabled()) {
                // Same route, same controller, reachable a second time as RFC 10008 QUERY.
                $cacheIndex[] = [
                    'regex' => RouteRegexFactory::build($route),
                    'method' => HttpMethodEnum::Query->value,
                    'key' => $routeCacheKey,
                    'controllerClass' => $className,
                ];
            }
        }

        $this->store($cache, new CacheItem(
            AbstractRouter::CACHE_INDEX_KEY,
            json_encode($cacheIndex, JSON_THROW_ON_ERROR),
            $cache->getDefaultCacheLifetime()
        ));
    }

    /**
     * Without the index every request would rebuild it and then answer 404, so a failed write stops the build.
     */
    private function store(CacheInterface $cache, CacheItem $cacheItem): void
    {
        if (!$cache->set($cacheItem)) {
            throw new \RuntimeException(\sprintf(
                'The route cache could not write "%s" to %s; check that its storage is writable',
                $cacheItem->getKey(),
                $cache::class
            ));
        }
    }

    private function getRouteCacheKey(Route $route): string
    {
        return \sprintf('%s.%s_%s', AbstractRouter::CACHE_ROUTE_KEY, $route->getMethod()->value, $route->getUrl());
    }
}
