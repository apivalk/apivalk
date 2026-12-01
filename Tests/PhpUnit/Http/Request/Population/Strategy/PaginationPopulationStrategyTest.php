<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Request\Population\Strategy;

use apivalk\apivalk\Documentation\ApivalkRequestDocumentation;
use apivalk\apivalk\Http\Request\AbstractApivalkRequest;
use apivalk\apivalk\Http\Request\Pagination\OffsetPaginator;
use apivalk\apivalk\Http\Request\Pagination\PagePaginator;
use apivalk\apivalk\Http\Request\Parameter\ParameterBag;
use apivalk\apivalk\Http\Request\Population\RequestPopulationContext;
use apivalk\apivalk\Http\Request\Population\Strategy\PaginationPopulationStrategy;
use apivalk\apivalk\Router\Route\Pagination\Pagination;
use apivalk\apivalk\Router\Route\Pagination\PaginationTypeEnum;
use apivalk\apivalk\Router\Route\Route;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

final class PaginationPopulationStrategyTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $query = [];

    /** @var array<string, string> */
    private array $serverParams = [];

    private function serverRequest(): ServerRequest
    {
        return new ServerRequest('GET', '/', [], null, '1.1', $this->serverParams)->withQueryParams($this->query);
    }

    public function testNoPaginationOnRouteLeavesPaginatorNull(): void
    {
        $route = Route::get('/api/v1/animals');

        $request = $this->makeRequest();
        $strategy = new PaginationPopulationStrategy();
        $strategy->populate($request, new RequestPopulationContext($route, new ApivalkRequestDocumentation(), $this->serverRequest()));

        $this->assertNull($request->paginator());
    }

    public function testPagePaginatorIsCreatedForPageType(): void
    {
        $this->query['page'] = '2';
        $this->query['per_page'] = '10';

        $route = Route::get('/api/v1/animals');
        $route->pagination(new Pagination(PaginationTypeEnum::Page, 100));

        $request = $this->makeRequest();
        $strategy = new PaginationPopulationStrategy();
        $strategy->populate($request, new RequestPopulationContext($route, new ApivalkRequestDocumentation(), $this->serverRequest()));

        $this->assertInstanceOf(PagePaginator::class, $request->paginator());
    }

    public function testOffsetPaginatorIsCreatedForOffsetType(): void
    {
        $this->query['limit'] = '20';
        $this->query['offset'] = '40';

        $route = Route::get('/api/v1/animals');
        $route->pagination(new Pagination(PaginationTypeEnum::Offset, 100));

        $request = $this->makeRequest();
        $strategy = new PaginationPopulationStrategy();
        $strategy->populate($request, new RequestPopulationContext($route, new ApivalkRequestDocumentation(), $this->serverRequest()));

        $this->assertInstanceOf(OffsetPaginator::class, $request->paginator());
    }

    private function makeRequest(): AbstractApivalkRequest
    {
        return new class extends AbstractApivalkRequest {
            /** @var mixed */
            private $paginator;

            public static function getDocumentation(): ApivalkRequestDocumentation
            {
                return new ApivalkRequestDocumentation();
            }

            public function query(): ParameterBag
            {
                return new ParameterBag();
            }

            public function setPaginator($paginator): void
            {
                $this->paginator = $paginator;
            }

            public function paginator()
            {
                return $this->paginator;
            }
        };
    }
}
