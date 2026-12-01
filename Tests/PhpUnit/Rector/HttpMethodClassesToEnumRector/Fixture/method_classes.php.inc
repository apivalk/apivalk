<?php

namespace App\Http;

use apivalk\apivalk\Http\Method\GetMethod;
use apivalk\apivalk\Http\Method\MethodInterface;
use apivalk\apivalk\Http\Method\PatchMethod;
use apivalk\apivalk\Router\Route\Route;

final class Routes
{
    public function route(): Route
    {
        return new Route('/pets', new GetMethod());
    }

    public function isPatch(Route $route): bool
    {
        return $route->getMethod() instanceof PatchMethod;
    }

    public function isQuery(string $requestMethod): bool
    {
        return $requestMethod === MethodInterface::METHOD_QUERY;
    }

    public function name(Route $route): string
    {
        return $route->getMethod()->getName();
    }
}

?>
-----
<?php

namespace App\Http;

use apivalk\apivalk\Http\Method\GetMethod;
use apivalk\apivalk\Http\Method\MethodInterface;
use apivalk\apivalk\Http\Method\PatchMethod;
use apivalk\apivalk\Router\Route\Route;

final class Routes
{
    public function route(): Route
    {
        return new Route('/pets', \apivalk\apivalk\Http\Method\HttpMethodEnum::Get);
    }

    public function isPatch(Route $route): bool
    {
        return $route->getMethod() === \apivalk\apivalk\Http\Method\HttpMethodEnum::Patch;
    }

    public function isQuery(string $requestMethod): bool
    {
        return $requestMethod === \apivalk\apivalk\Http\Method\HttpMethodEnum::Query->value;
    }

    public function name(Route $route): string
    {
        return $route->getMethod()->value;
    }
}

?>
