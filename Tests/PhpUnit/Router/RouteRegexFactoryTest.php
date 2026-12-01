<?php

declare(strict_types=1);

namespace Router;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Router\Route\RouteRegexFactory;
use PHPUnit\Framework\TestCase;

final class RouteRegexFactoryTest extends TestCase
{
    public function testGetUrlRegexPattern(): void
    {
        $method = HttpMethodEnum::Get;

        $route = new Route('/users', $method);
        $this->assertSame('#^\/users$#', RouteRegexFactory::build($route));

        $route = new Route('/users/{id}', $method);
        $this->assertSame('#^\/users\/([a-zA-Z0-9_\-\.]+)$#', RouteRegexFactory::build($route));

        $route = new Route('/users/{id}/profile/{type}', $method);
        $this->assertSame('#^\/users\/([a-zA-Z0-9_\-\.]+)\/profile\/([a-zA-Z0-9_\-\.]+)$#', RouteRegexFactory::build($route));
    }

    public function testUnderscoreInParamNames(): void
    {
        $method = HttpMethodEnum::Get;

        $route = new Route('/animals/{animal_uuid}', $method);
        $this->assertSame('#^\/animals\/([a-zA-Z0-9_\-\.]+)$#', RouteRegexFactory::build($route));
    }
}
