<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Controller\Resource;

use apivalk\apivalk\Http\Controller\Resource\AbstractCreateResourceController;
use apivalk\apivalk\Http\Controller\Resource\AbstractDeleteResourceController;
use apivalk\apivalk\Http\Controller\Resource\AbstractListResourceController;
use apivalk\apivalk\Http\Controller\Resource\AbstractResourceController;
use apivalk\apivalk\Http\Controller\Resource\AbstractUpdateResourceController;
use apivalk\apivalk\Http\Controller\Resource\AbstractViewResourceController;
use apivalk\apivalk\Http\Request\ApivalkRequestInterface;
use apivalk\apivalk\Http\Response\AbstractApivalkResponse;
use apivalk\apivalk\Http\Response\DeletedApivalkResponse;
use apivalk\apivalk\Http\Response\Resource\ResourceCreatedResponse;
use apivalk\apivalk\Http\Response\Pagination\PagePaginationResponse;
use apivalk\apivalk\Http\Response\Resource\ResourceListResponse;
use apivalk\apivalk\Http\Response\Resource\ResourceUpdatedResponse;
use apivalk\apivalk\Http\Response\Resource\ResourceViewResponse;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Tests\PhpUnit\Resource\Stub\AnimalResource;
use apivalk\apivalk\Tests\PhpUnit\Resource\Stub\CreateAnimalController;
use apivalk\apivalk\Tests\PhpUnit\Resource\Stub\DeleteAnimalController;
use apivalk\apivalk\Tests\PhpUnit\Resource\Stub\ListAnimalsController;
use apivalk\apivalk\Tests\PhpUnit\Resource\Stub\UpdateAnimalController;
use apivalk\apivalk\Tests\PhpUnit\Resource\Stub\ViewAnimalController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ResourceControllerRouteMethodTest extends TestCase
{
    /**
     * @return \Iterator<string, array{class-string<\apivalk\apivalk\Http\Controller\Resource\AbstractResourceController<\apivalk\apivalk\Tests\PhpUnit\Resource\Stub\AnimalResource>>, string}>
     */
    public static function stubControllerProvider(): \Iterator
    {
        yield 'create' => [CreateAnimalController::class, 'POST'];
        yield 'view' => [ViewAnimalController::class, 'GET'];
        yield 'update' => [UpdateAnimalController::class, 'PATCH'];
        yield 'delete' => [DeleteAnimalController::class, 'DELETE'];
        yield 'list' => [ListAnimalsController::class, 'GET'];
    }

    /**
     * @param class-string<AbstractResourceController<AnimalResource>> $controllerClass
     */
    #[DataProvider('stubControllerProvider')]
    public function testMatchingRouteMethodIsAccepted(string $controllerClass, string $expectedMethod): void
    {
        $this->assertEquals($expectedMethod, $controllerClass::getRoute()->getMethod()->value);
    }

    public function testCreateAcceptsPutForFullReplace(): void
    {
        $controllerClass = (new class extends AbstractCreateResourceController {
            protected static function buildRoute(): Route
            {
                return Route::put('/api/v1/animals/{animal_uuid}');
            }

            public static function getResourceClass(): string
            {
                return AnimalResource::class;
            }

            public function __invoke(ApivalkRequestInterface $request): ResourceCreatedResponse
            {
                return new ResourceCreatedResponse($this->getResource($request));
            }
        })::class;

        $this->assertEquals('PUT', $controllerClass::getRoute()->getMethod()->value);
    }

    public function testCreateRejectsPatch(): void
    {
        $controllerClass = (new class extends AbstractCreateResourceController {
            protected static function buildRoute(): Route
            {
                return Route::patch('/api/v1/animals');
            }

            public static function getResourceClass(): string
            {
                return AnimalResource::class;
            }

            public function __invoke(ApivalkRequestInterface $request): ResourceCreatedResponse
            {
                return new ResourceCreatedResponse($this->getResource($request));
            }
        })::class;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches(
            '/must return a POST or PUT route from buildRoute\(\), got "PATCH" for "\/api\/v1\/animals"/'
        );

        $controllerClass::getRoute();
    }

    public function testUpdateRejectsPut(): void
    {
        $controllerClass = (new class extends AbstractUpdateResourceController {
            protected static function buildRoute(): Route
            {
                return Route::put('/api/v1/animals/{animal_uuid}');
            }

            public static function getResourceClass(): string
            {
                return AnimalResource::class;
            }

            public function __invoke(ApivalkRequestInterface $request): ResourceUpdatedResponse
            {
                return new ResourceUpdatedResponse($this->getResource($request));
            }
        })::class;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches(
            '/must return a PATCH route from buildRoute\(\), got "PUT" for "\/api\/v1\/animals\/\{animal_uuid\}"/'
        );

        $controllerClass::getRoute();
    }

    public function testViewRejectsPost(): void
    {
        $controllerClass = (new class extends AbstractViewResourceController {
            protected static function buildRoute(): Route
            {
                return Route::post('/api/v1/animals/{animal_uuid}');
            }

            public static function getResourceClass(): string
            {
                return AnimalResource::class;
            }

            public function __invoke(ApivalkRequestInterface $request): ResourceViewResponse
            {
                return new ResourceViewResponse(new AnimalResource());
            }
        })::class;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/must return a GET route from buildRoute\(\), got "POST"/');

        $controllerClass::getRoute();
    }

    public function testDeleteRejectsGet(): void
    {
        $controllerClass = (new class extends AbstractDeleteResourceController {
            protected static function buildRoute(): Route
            {
                return Route::get('/api/v1/animals/{animal_uuid}');
            }

            public static function getResourceClass(): string
            {
                return AnimalResource::class;
            }

            public function __invoke(ApivalkRequestInterface $request): DeletedApivalkResponse
            {
                return new DeletedApivalkResponse();
            }
        })::class;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/must return a DELETE route from buildRoute\(\), got "GET"/');

        $controllerClass::getRoute();
    }

    public function testListRejectsPost(): void
    {
        $controllerClass = (new class extends AbstractListResourceController {
            protected static function buildRoute(): Route
            {
                return Route::post('/api/v1/animals');
            }

            public static function getResourceClass(): string
            {
                return AnimalResource::class;
            }

            public function __invoke(ApivalkRequestInterface $request): ResourceListResponse
            {
                return new ResourceListResponse([], new PagePaginationResponse(1, 25, false));
            }
        })::class;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/must return a GET route from buildRoute\(\), got "POST"/');

        $controllerClass::getRoute();
    }
}
