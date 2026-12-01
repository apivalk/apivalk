<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Controller\Resource;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Http\Request\Resource\ResourceRequest;
use apivalk\apivalk\Http\Response\BadRequestApivalkResponse;
use apivalk\apivalk\Http\Response\DeletedApivalkResponse;
use apivalk\apivalk\Http\Response\ForbiddenApivalkResponse;
use apivalk\apivalk\Resource\AbstractResource;
use apivalk\apivalk\Router\Route\Route;

/**
 * @template TResource of AbstractResource
 * @extends AbstractResourceController<TResource>
 */
abstract class AbstractDeleteResourceController extends AbstractResourceController
{
    #[\Override]
    public static function getRoute(): Route
    {
        $route = parent::getRoute();

        static::assertRouteMethod(
            $route,
            [HttpMethodEnum::Delete],
            'Delete resource controllers document no request body.'
        );

        return $route;
    }

}
