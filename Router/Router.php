<?php

declare(strict_types=1);

namespace apivalk\apivalk\Router;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Cache\CacheItem;
use apivalk\apivalk\Http\Controller\AbstractApivalkController;
use apivalk\apivalk\Http\Response\MethodNotAllowedApivalkResponse;
use apivalk\apivalk\Http\Response\NotFoundApivalkResponse;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Router\Route\RouteCacheFactory;
use apivalk\apivalk\Router\Route\RouteJsonSerializer;
use Psr\Http\Message\ServerRequestInterface;

class Router extends AbstractRouter
{
    /**
     * The decoded index and the raw route JSON, kept for as long as the index cache item lives.
     * A long-running worker then serves requests without reading and decoding the cache files
     * each time. Routes are still deserialized per request because their properties are mutated
     * while a request is documented and populated.
     *
     * @var array<int, array{
     *     regex: string,
     *     method: string,
     *     key: string,
     *     controllerClass: class-string<AbstractApivalkController>
     * }>|null
     */
    private ?array $routeIndex = null;
    private ?\DateTimeImmutable $routeIndexExpiresAt = null;
    /** @var array<string, string> */
    private array $routeJsonByKey = [];

    #[\Override]
    public function match(ServerRequestInterface $serverRequest): RouteMatch|NotFoundApivalkResponse|MethodNotAllowedApivalkResponse
    {
        $routeIndexCache = $this->getRouteIndexCache();
        if ($routeIndexCache === null) {
            return new NotFoundApivalkResponse();
        }

        $matchingRoutes = $this->getMatchingRoutes($routeIndexCache, $serverRequest->getUri()->getPath() ?: '/');
        if (\count($matchingRoutes) === 0) {
            return new NotFoundApivalkResponse();
        }

        $matchingRoute = $matchingRoutes[$serverRequest->getMethod()] ?? null;
        if ($matchingRoute === null) {
            // RFC 9110 section 15.5.6: a 405 must name the methods the resource supports.
            $methodNotAllowed = new MethodNotAllowedApivalkResponse();
            $methodNotAllowed->addHeaders(['Allow' => implode(', ', array_keys($matchingRoutes))]);

            return $methodNotAllowed;
        }

        return new RouteMatch($matchingRoute['route'], $matchingRoute['controllerClass']);
    }

    /**
     * @return array<int, array{
     *     regex: string,
     *     method: string,
     *     key: string,
     *     controllerClass: class-string<AbstractApivalkController>
     * }>|null
     */
    private function getRouteIndexCache(): ?array
    {
        if ($this->routeIndex !== null && !$this->isRouteIndexExpired()) {
            return $this->routeIndex;
        }

        $indexCacheItem = $this->getCache()->get(self::CACHE_INDEX_KEY);
        if (!$indexCacheItem instanceof CacheItem) {
            // The index expires during the lifetime of long-running processes, so rebuild it here
            // rather than relying on the constructor alone.
            new RouteCacheFactory($this)->build();
            $indexCacheItem = $this->getCache()->get(self::CACHE_INDEX_KEY);
        }

        if (!$indexCacheItem instanceof CacheItem) {
            return null;
        }

        $indexCache = json_decode($indexCacheItem->getValue(), true);
        if (!\is_array($indexCache)) {
            return null;
        }

        $this->routeIndex = $indexCache;
        $this->routeIndexExpiresAt = $indexCacheItem->getExpiresAt();
        $this->routeJsonByKey = [];

        return $indexCache;
    }

    /**
     * @param array<int, array{regex: string, method: string, key: string, controllerClass: class-string<AbstractApivalkController>}> $indexCache
     *
     * @return array<string, array{route: Route, controllerClass: class-string<AbstractApivalkController>}>
     */
    private function getMatchingRoutes(array $indexCache, string $requestUrlPath): array
    {
        $matchingRoutes = [];

        foreach ($indexCache as $indexEntry) {
            if (preg_match($indexEntry['regex'], $requestUrlPath)) {
                $routeJson = $this->getRouteJson($indexEntry['key']);
                if ($routeJson === null) {
                    continue;
                }

                $route = RouteJsonSerializer::deserialize($routeJson);

                // Keyed by the index entry, not the route: a query-enabled route is indexed
                // under both its own method and QUERY while staying one GET route.
                $matchingRoutes[$indexEntry['method']] = [
                    'route' => $route,
                    'controllerClass' => $indexEntry['controllerClass'],
                ];
            }
        }

        return $matchingRoutes;
    }

    /**
     * @return array<int, array{route: Route, controllerClass: string}>
     */
    #[\Override]
    public function getRoutes(): array
    {
        $routeIndexCache = $this->getRouteIndexCache();
        if ($routeIndexCache === null) {
            return [];
        }

        $routes = [];

        foreach ($routeIndexCache as $indexEntry) {
            if ($indexEntry['method'] === HttpMethodEnum::Query->value) {
                // The QUERY alias points at a route that is already listed under its own
                // method, and the documentation generator derives the QUERY operation itself.
                continue;
            }

            $routeJson = $this->getRouteJson($indexEntry['key']);
            if ($routeJson === null) {
                continue;
            }

            $routes[] = [
                'route' => RouteJsonSerializer::deserialize($routeJson),
                'controllerClass' => $indexEntry['controllerClass']
            ];
        }

        return $routes;
    }

    private function getRouteJson(string $key): ?string
    {
        if (isset($this->routeJsonByKey[$key])) {
            return $this->routeJsonByKey[$key];
        }

        $routeCacheItem = $this->getCache()->get($key);
        if (!$routeCacheItem instanceof CacheItem) {
            return null;
        }

        return $this->routeJsonByKey[$key] = $routeCacheItem->getValue();
    }

    private function isRouteIndexExpired(): bool
    {
        return $this->routeIndexExpiresAt instanceof \DateTimeImmutable
            && new \DateTimeImmutable() >= $this->routeIndexExpiresAt;
    }
}
