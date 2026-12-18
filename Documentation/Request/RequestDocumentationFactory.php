<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Request;

use apivalk\apivalk\Resource\ResourceModeEnum;
use apivalk\apivalk\Documentation\Property\StringProperty;
use apivalk\apivalk\Documentation\ApivalkRequestDocumentation;
use apivalk\apivalk\Documentation\OpenAPI\Generator\OperationGenerator;
use apivalk\apivalk\Http\Controller\Resource\AbstractCreateResourceController;
use apivalk\apivalk\Http\Controller\Resource\AbstractDeleteResourceController;
use apivalk\apivalk\Http\Controller\Resource\AbstractListResourceController;
use apivalk\apivalk\Http\Controller\Resource\AbstractResourceController;
use apivalk\apivalk\Http\Controller\Resource\AbstractUpdateResourceController;
use apivalk\apivalk\Http\Controller\Resource\AbstractViewResourceController;
use apivalk\apivalk\Http\Request\RequestClassResolver;
use apivalk\apivalk\Resource\AbstractResource;
use apivalk\apivalk\Router\Route\Route;

final class RequestDocumentationFactory
{
    /**
     * Request documentation for a resource in a given mode — body properties only.
     * Path properties come from Route::getPathProperties() (declared explicitly in getRoute()).
     * Route-derived query properties (pagination, sorting, filtering) are intentionally excluded
     * so that OperationGenerator can add them without duplication when building OpenAPI specs.
     *
     * Use buildRuntimeDocumentation() when you need the fully merged documentation for request
     * population and validation.
     */
    public static function createRequestDocumentation(
        AbstractResource $resource,
        ResourceModeEnum $mode
    ): ApivalkRequestDocumentation {
        $documentation = new ApivalkRequestDocumentation();

        if ($mode === ResourceModeEnum::Create || $mode === ResourceModeEnum::Update) {
            $excluded = $resource->excludeFromMode($mode);

            foreach ($resource->getProperties() as $property) {
                if (\in_array($property->getPropertyName(), $excluded, true)) {
                    continue;
                }

                if ($mode === ResourceModeEnum::Update) {
                    $property = clone $property;
                    $property->setIsRequired(false);
                }

                $documentation->addBodyProperty($property);
            }
        }

        return $documentation;
    }

    /**
     * Fully merged documentation for request population and validation at runtime. Combines base
     * request documentation, resource body properties, and route-derived path/query properties
     * (path params, pagination, sorting, filtering).
     *
     * @param class-string<\apivalk\apivalk\Http\Controller\AbstractApivalkController> $controllerClass
     */
    public static function buildRuntimeDocumentation(
        Route $route,
        string $controllerClass
    ): ApivalkRequestDocumentation {
        $requestClass = RequestClassResolver::resolve($controllerClass);
        $documentation = $requestClass::getDocumentation();

        if (\is_subclass_of($controllerClass, AbstractResourceController::class)) {
            $resource = $controllerClass::getEmptyResource();
            $mode = self::getModeFromController($controllerClass);
            $resourceDocumentation = self::createRequestDocumentation($resource, $mode);

            foreach ($resourceDocumentation->getBodyProperties() as $property) {
                $documentation->addBodyProperty($property);
            }
        }

        foreach ($route->getPathProperties() as $property) {
            $documentation->addPathProperty($property);
        }

        foreach (OperationGenerator::getPaginationProperties($route) as $property) {
            $documentation->addQueryProperty($property);
        }

        foreach (OperationGenerator::getPaginationAliasProperties($route) as $property) {
            $documentation->addQueryProperty($property);
        }

        $orderProperty = OperationGenerator::getOrderProperty($route);
        if ($orderProperty instanceof StringProperty) {
            // The pattern documents the syntax in OpenAPI. At runtime RequestValidator checks every
            // sort field and names the bad one, so the pattern would only add a second, vaguer error.
            $documentation->addQueryProperty($orderProperty->setPattern(null));
        }

        foreach (OperationGenerator::getFilterProperties($route) as $property) {
            $documentation->addQueryProperty($property);
        }

        foreach ($route->getSortings() as $sorting) {
            $documentation->addAvailableSortField($sorting->getField());
        }

        return $documentation;
    }

    /**
     * @param class-string<AbstractResourceController<AbstractResource>> $controllerClass
     */
    public static function getModeFromController(string $controllerClass): ResourceModeEnum
    {
        if (\is_subclass_of($controllerClass, AbstractCreateResourceController::class)) {
            return ResourceModeEnum::Create;
        }
        if (\is_subclass_of($controllerClass, AbstractUpdateResourceController::class)) {
            return ResourceModeEnum::Update;
        }
        if (\is_subclass_of($controllerClass, AbstractDeleteResourceController::class)) {
            return ResourceModeEnum::Delete;
        }
        if (\is_subclass_of($controllerClass, AbstractViewResourceController::class)) {
            return ResourceModeEnum::View;
        }
        if (\is_subclass_of($controllerClass, AbstractListResourceController::class)) {
            return ResourceModeEnum::List;
        }

        return ResourceModeEnum::View;
    }
}
