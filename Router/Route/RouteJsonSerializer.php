<?php

declare(strict_types=1);

namespace apivalk\apivalk\Router\Route;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Documentation\OpenAPI\Object\TagObject;
use apivalk\apivalk\Documentation\Property\AbstractProperty;
use apivalk\apivalk\Documentation\Property\PropertySerializer;
use apivalk\apivalk\Router\RateLimit\RateLimitInterface;
use apivalk\apivalk\Router\Route\Filter\FilterInterface;
use apivalk\apivalk\Router\Route\Filter\OperatorEnum;
use apivalk\apivalk\Router\Route\Sort\Sort;
use apivalk\apivalk\Router\Route\Pagination\Pagination;
use apivalk\apivalk\Router\Route\Pagination\PaginationTypeEnum;
use apivalk\apivalk\Security\RouteAuthorization;

/** @phpstan-import-type SerializedProperty from PropertySerializer */
class RouteJsonSerializer
{
    /**
     * @return array{
     *     url: string,
     *     method: string,
     *     description: string|null,
     *     summary: string|null,
     *     tags: array<int, array{
     *         name: string,
     *         description: string|null
     *     }>,
     *     routeAuthorization: array{
     *         securitySchemeName: string,
     *         scopes: string[],
     *         permissions: string[]
     *     }|null,
     *     rateLimit: array{
     *          class: class-string<RateLimitInterface>,
     *          name: string,
     *          maxAttempts: int,
     *          windowSeconds: int
     *     }|null,
     *     sortings: array<int, array{
     *            field: string,
     *            asc: bool
     *        }>|null,
     *     pagination: array{
     *          type: string,
     *          maxLimit: int
     *     }|null,
     *     queryEnabled: bool,
     *     filters: array<int, array{
     *          class: class-string<FilterInterface>,
     *          operators: string[],
     *          property: SerializedProperty
     *     }>|null,
     *     pathProperties: list<SerializedProperty>|null,
     *     excludedFromDocumentation: bool,
     *     metadata: array<string, string|int|float|bool>
     * }
     */
    public static function serialize(Route $route): array
    {
        $tags = [];
        foreach ($route->getTags() as $tag) {
            $tags[] = ['name' => $tag->getName(), 'description' => $tag->getDescription()];
        }

        $routeAuthorization = $route->getRouteAuthorization();
        if ($routeAuthorization instanceof RouteAuthorization) {
            $routeAuthorizationData = [
                'securitySchemeName' => $routeAuthorization->getSecuritySchemeName(),
                'scopes' => $routeAuthorization->getRequiredScopes(),
                'permissions' => $routeAuthorization->getRequiredPermissions(),
            ];
        }

        $rateLimit = $route->getRateLimit();
        if ($rateLimit instanceof RateLimitInterface) {
            $rateLimitData = [
                'class' => $rateLimit::class,
                'name' => $rateLimit->getName(),
                'maxAttempts' => $rateLimit->getMaxAttempts(),
                'windowSeconds' => $rateLimit->getWindowInSeconds(),
            ];
        }

        $orderings = $route->getSortings();
        foreach ($orderings as $curOrdering) {
            $orderingsData[] = ['field' => $curOrdering->getField(), 'asc' => $curOrdering->isAsc()];
        }

        $pagination = $route->getPagination();
        if ($pagination instanceof Pagination) {
            $paginationData = [
                'type' => $pagination->getType()->value,
                'maxLimit' => $pagination->getMaxLimit(),
            ];
        }

        $filters = $route->getFilters();
        foreach ($filters as $filter) {
            $filtersData[] = [
                'class' => $filter::class,
                'operators' => array_column($filter->getAllowedOperators(), 'value'),
                'property' => PropertySerializer::serialize($filter->getProperty()),
            ];
        }

        $pathProperties = $route->getPathProperties();
        foreach ($pathProperties as $property) {
            $pathPropertiesData[] = PropertySerializer::serialize($property);
        }

        return [
            'url' => $route->getUrl(),
            'method' => $route->getMethod()->value,
            'description' => $route->getDescription(),
            'summary' => $route->getSummary(),
            'tags' => $tags,
            'routeAuthorization' => $routeAuthorizationData ?? null,
            'rateLimit' => $rateLimitData ?? null,
            'sortings' => $orderingsData ?? null,
            'pagination' => $paginationData ?? null,
            'filters' => $filtersData ?? null,
            'queryEnabled' => $route->isQueryEnabled(),
            'pathProperties' => $pathPropertiesData ?? null,
            'excludedFromDocumentation' => $route->isExcludedFromDocumentation(),
            'metadata' => $route->getMetadata(),
        ];
    }

    /** @param string $json should contain JSON in the format returned by RouteJsonSerializer::serialize */
    public static function deserialize(string $json): Route
    {
        $jsonArray = json_decode($json, true);

        if (!\is_array($jsonArray)) {
            throw new \InvalidArgumentException('Invalid JSON provided to Route::byJson');
        }

        if (!isset($jsonArray['url'], $jsonArray['method'])) {
            throw new \InvalidArgumentException('Missing required keys (url, method) in Route JSON');
        }

        $tags = [];
        foreach ($jsonArray['tags'] ?? [] as $tag) {
            $tags[] = new TagObject($tag['name'], $tag['description']);
        }

        $routeAuthorization = null;
        $routeAuthorizationData = $jsonArray['routeAuthorization'] ?? null;
        if ($routeAuthorizationData !== null) {
            $routeAuthorization = new RouteAuthorization(
                $routeAuthorizationData['securitySchemeName'],
                $routeAuthorizationData['scopes'],
                $routeAuthorizationData['permissions']
            );
        }

        $rateLimit = null;
        $rateLimitData = $jsonArray['rateLimit'] ?? null;
        if (($rateLimitData !== null)
            && \class_exists($rateLimitData['class'])) {
            $rateLimit = new $rateLimitData['class'](
                $rateLimitData['name'],
                $rateLimitData['maxAttempts'],
                $rateLimitData['windowSeconds']
            );

            if (!$rateLimit instanceof RateLimitInterface) {
                throw new \UnexpectedValueException(\sprintf(
                    'Cached rate limit "%s" does not implement %s',
                    $rateLimitData['class'],
                    RateLimitInterface::class
                ));
            }
        }

        $orderings = [];
        $orderingsData = $jsonArray['sortings'] ?? null;
        if ($orderingsData !== null) {
            foreach ($orderingsData as $ordering) {
                if ($ordering['asc']) {
                    $orderings[] = Sort::asc($ordering['field']);
                } else {
                    $orderings[] = Sort::desc($ordering['field']);
                }
            }
        }

        $pagination = null;
        $paginationData = $jsonArray['pagination'] ?? null;
        if ($paginationData !== null) {
            $pagination = new Pagination(PaginationTypeEnum::from($paginationData['type']));
            $pagination->setMaxLimit($paginationData['maxLimit']);
        }

        $filters = [];
        $filtersData = $jsonArray['filters'] ?? null;
        if ($filtersData !== null) {
            foreach ($filtersData as $filterData) {
                $property = PropertySerializer::deserialize($filterData['property']);
                $filterClass = $filterData['class'];
                $operators = array_map(OperatorEnum::from(...), $filterData['operators']);
                $filter = new $filterClass($property, ...$operators);

                if (!$filter instanceof FilterInterface) {
                    throw new \UnexpectedValueException(\sprintf(
                        'Cached filter "%s" does not implement %s',
                        $filterClass,
                        FilterInterface::class
                    ));
                }

                $filters[] = $filter;
            }
        }

        $route = new Route(
            $jsonArray['url'],
            HttpMethodEnum::from($jsonArray['method']),
            $jsonArray['description'] ?? null,
            $jsonArray['summary'] ?? null,
            $tags,
            $routeAuthorization,
            $rateLimit,
            $orderings,
            $pagination,
            $filters
        );

        $pathPropertiesData = $jsonArray['pathProperties'] ?? null;
        if ($pathPropertiesData !== null) {
            foreach ($pathPropertiesData as $data) {
                $route->pathProperty(PropertySerializer::deserialize($data));
            }
        }

        if ($jsonArray['excludedFromDocumentation'] ?? false) {
            $route->excludeFromDocumentation();
        }

        if ($jsonArray['queryEnabled'] ?? false) {
            $route->enableQuery();
        }

        foreach ($jsonArray['metadata'] ?? [] as $key => $value) {
            $route->metadata($key, $value);
        }

        return $route;
    }
}
