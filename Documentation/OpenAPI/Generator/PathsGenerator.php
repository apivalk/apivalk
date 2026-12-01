<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Generator;

use apivalk\apivalk\Documentation\OpenAPI\Object\PathsObject;
use apivalk\apivalk\Router\Route\Route;

class PathsGenerator
{
    public function __construct(
        private readonly bool $documentLocaleHeaders = true,
        private readonly bool $flatFilters = false
    ) {
    }

    /**
     * @param array<int, array{controllerClass: string, route: Route}> $routes All routes with controller class name that have the same URL pattern but different methods. Example: ['controllerClass' => 'CreateController', 'route' => $createControllerRoute]
     */
    public function generate(string $url, array $routes): PathsObject
    {
        $pathItemGenerator = new PathItemGenerator($this->documentLocaleHeaders, $this->flatFilters);

        return new PathsObject($url, $pathItemGenerator->generate($routes));
    }
}
