<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Generator;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Documentation\OpenAPI\Object\OperationObject;
use apivalk\apivalk\Documentation\OpenAPI\Object\PathItemObject;
use apivalk\apivalk\Documentation\Request\RequestDocumentationFactory;
use apivalk\apivalk\Documentation\Response\ControllerResponseScanner;
use apivalk\apivalk\Documentation\Response\ResponseDocumentationFactory;
use apivalk\apivalk\Http\Controller\AbstractApivalkController;
use apivalk\apivalk\Http\Controller\Resource\AbstractDeleteResourceController;
use apivalk\apivalk\Http\Controller\Resource\AbstractResourceController;
use apivalk\apivalk\Resource\AbstractResource;
use apivalk\apivalk\Http\Request\RequestClassResolver;
use apivalk\apivalk\Router\Route\Route;

class PathItemGenerator
{
    public function __construct(
        private readonly bool $documentLocaleHeaders = true,
        private readonly bool $flatFilters = false
    ) {
    }

    /**
     * @param array<int, array{controllerClass: string, route: Route}> $routes All routes with controller class name that have the same URL pattern but different methods.
     */
    public function generate(array $routes): PathItemObject
    {
        $operationGenerator = new OperationGenerator($this->documentLocaleHeaders, $this->flatFilters);

        $get = null;
        $put = null;
        $post = null;
        $delete = null;
        $options = null;
        $head = null;
        $patch = null;
        $trace = null;
        $query = null;

        foreach ($routes as $routeContainer) {
            $route = $routeContainer['route'];
            /** @var class-string<AbstractApivalkController> $controllerClass */
            $controllerClass = $routeContainer['controllerClass'];

            $operation = $this->generateOperation($operationGenerator, $route, $controllerClass);

            if ($route->getMethod() === HttpMethodEnum::Get) {
                $get = $operation;

                if ($route->isQueryEnabled()) {
                    $query = $this->generateOperation($operationGenerator, $route, $controllerClass, true);
                }
            }

            if ($route->getMethod() === HttpMethodEnum::Patch) {
                $patch = $operation;
            }

            if ($route->getMethod() === HttpMethodEnum::Delete) {
                $delete = $operation;
            }

            if ($route->getMethod() === HttpMethodEnum::Post) {
                $post = $operation;
            }

            if ($route->getMethod() === HttpMethodEnum::Put) {
                $put = $operation;
            }
        }

        return new PathItemObject(
            null,
            null,
            $get,
            $put,
            $post,
            $delete,
            $options,
            $head,
            $patch,
            $trace,
            [],
            $query
        );
    }

    /**
     * @param class-string<AbstractApivalkController> $controllerClass
     */
    private function generateOperation(
        OperationGenerator $operationGenerator,
        Route $route,
        string $controllerClass,
        bool $asQueryOperation = false
    ): OperationObject {
        if (\is_subclass_of($controllerClass, AbstractResourceController::class)) {
            return $this->generateResourceOperation(
                $operationGenerator,
                $route,
                $controllerClass,
                $asQueryOperation
            );
        }

        $requestClass = RequestClassResolver::resolve($controllerClass);
        $responseClasses = ControllerResponseScanner::scan($controllerClass);

        $requestDocumentation = $requestClass::getDocumentation();
        foreach ($route->getPathProperties() as $property) {
            $requestDocumentation->addPathProperty($property);
        }

        return $operationGenerator->generate(
            $route,
            $requestDocumentation,
            $responseClasses,
            $asQueryOperation
        );
    }

    /**
     * @param class-string<AbstractResourceController<AbstractResource>> $controllerClass
     */
    private function generateResourceOperation(
        OperationGenerator $operationGenerator,
        Route $route,
        string $controllerClass,
        bool $asQueryOperation = false
    ): OperationObject {
        $resource = $controllerClass::getEmptyResource();
        $mode = RequestDocumentationFactory::getModeFromController($controllerClass);

        $requestDocumentation = RequestDocumentationFactory::createRequestDocumentation($resource, $mode);
        foreach ($route->getPathProperties() as $property) {
            $requestDocumentation->addPathProperty($property);
        }
        $responseDocumentation = ResponseDocumentationFactory::create($resource, $mode);

        $responseDocumentations = [];

        $isDeleteMode = \is_subclass_of($controllerClass, AbstractDeleteResourceController::class);

        foreach (ControllerResponseScanner::scan($controllerClass) as $responseClass) {
            $statusCode = (int)$responseClass::getStatusCode();
            $isSuccessResponse = $statusCode >= 200 && $statusCode < 300;

            // For non-delete success responses, use resource-derived documentation.
            // Delete success responses and all error responses use the class-declared documentation.
            $useResourceDoc = $isSuccessResponse && !$isDeleteMode;

            $responseDocumentations[] = [
                'statusCode' => $statusCode,
                'documentation' => $useResourceDoc ? $responseDocumentation : $responseClass::getDocumentation(),
            ];
        }

        return $operationGenerator->generateFromDocumentation(
            $route,
            $requestDocumentation,
            $responseDocumentations,
            $asQueryOperation
        );
    }
}
