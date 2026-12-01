<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Controller\Resource;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Http\Request\Resource\ResourceRequest;
use apivalk\apivalk\Http\Response\BadRequestApivalkResponse;
use apivalk\apivalk\Http\Response\ForbiddenApivalkResponse;
use apivalk\apivalk\Http\Response\Resource\ResourceListResponse;
use apivalk\apivalk\Resource\AbstractResource;
use apivalk\apivalk\Router\Route\Route;

/**
 * @template TResource of AbstractResource
 * @extends AbstractResourceController<TResource>
 */
abstract class AbstractListResourceController extends AbstractResourceController
{
    #[\Override]
    public static function getRoute(): Route
    {
        $resource = static::getEmptyResource();

        $route = static::buildRoute()
            ->tags($resource->tags())
            ->filtering($resource->availableFilters())
            ->sorting($resource->availableSortings());

        static::assertRouteMethod(
            $route,
            [HttpMethodEnum::Get],
            'List resource controllers document filters, sortings and pagination as query parameters.'
        );

        return $route;
    }

}
