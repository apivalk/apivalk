<?php

declare(strict_types=1);

namespace apivalk\apivalk\Router;

use apivalk\apivalk\Cache\CacheInterface;
use apivalk\apivalk\Http\Response\MethodNotAllowedApivalkResponse;
use apivalk\apivalk\Http\Response\NotFoundApivalkResponse;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Router\Route\RouteCacheFactory;
use apivalk\apivalk\Util\ClassLocator;
use Psr\Http\Message\ServerRequestInterface;

abstract class AbstractRouter
{
    public const CACHE_INDEX_KEY = 'apivalk.router.index';
    public const CACHE_ROUTE_KEY = 'apivalk.router.route';

    /**
     * The route and controller for the request's method and path, or the 404 or 405 to answer with.
     */
    abstract public function match(
        ServerRequestInterface $serverRequest
    ): RouteMatch|NotFoundApivalkResponse|MethodNotAllowedApivalkResponse;

    /**
     * @return array<int, array{route: Route, controllerClass: string}>
     */
    abstract public function getRoutes(): array;

    public function __construct(
        private readonly ClassLocator $classLocator,
        private readonly CacheInterface $cache
    ) {
        // PHP drops a surplus argument silently, so the 3.x controller factory argument would just vanish.
        if (\func_num_args() > 2) {
            throw new \ArgumentCountError(\sprintf(
                '%s takes no controller factory since apivalk 4.0, '
                . 'pass it to ApivalkConfiguration::setControllerFactory()',
                static::class
            ));
        }

        new RouteCacheFactory($this)->build();
    }

    public function getCache(): CacheInterface
    {
        return $this->cache;
    }

    public function getClassLocator(): ClassLocator
    {
        return $this->classLocator;
    }

}
