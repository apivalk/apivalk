<?php

declare(strict_types=1);

namespace apivalk\apivalk\Router;

use apivalk\apivalk\Http\Controller\AbstractApivalkController;
use apivalk\apivalk\Router\Route\Route;

final readonly class RouteMatch
{
    /**
     * @param Route                                   $route           the route as it was cached, used to populate the request
     * @param class-string<AbstractApivalkController> $controllerClass
     */
    public function __construct(public Route $route, public string $controllerClass)
    {
    }
}
