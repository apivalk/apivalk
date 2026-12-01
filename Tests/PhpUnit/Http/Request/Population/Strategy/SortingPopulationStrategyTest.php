<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Request\Population\Strategy;

use apivalk\apivalk\Documentation\ApivalkRequestDocumentation;
use apivalk\apivalk\Http\Request\AbstractApivalkRequest;
use apivalk\apivalk\Http\Request\Population\RequestPopulationContext;
use apivalk\apivalk\Http\Request\Population\Strategy\SortingPopulationStrategy;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Router\Route\Sort\Sort;
use apivalk\apivalk\Router\Route\Sort\SortBag;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

final class SortingPopulationStrategyTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $query = [];

    /** @var array<string, string> */
    private array $serverParams = [];

    private function serverRequest(): ServerRequest
    {
        return new ServerRequest('GET', '/', [], null, '1.1', $this->serverParams)->withQueryParams($this->query);
    }

    public function testPopulatesDefaultSortingsFromRoute(): void
    {
        $route = Route::get('/api/v1/animals');
        $route->sorting([Sort::asc('name'), Sort::desc('weight')]);

        $request = $this->makeRequest();
        $strategy = new SortingPopulationStrategy();
        $strategy->populate($request, new RequestPopulationContext($route, new ApivalkRequestDocumentation(), $this->serverRequest()));

        $bag = $request->sorting();
        $this->assertTrue($bag->has('name'));
        $this->assertTrue($bag->has('weight'));
        $this->assertTrue($bag->get('name')->isAsc());
        $this->assertTrue($bag->get('weight')->isDesc());
    }

    public function testOrderByQueryParamOverridesDirection(): void
    {
        $this->query['order_by'] = '-name';

        $route = Route::get('/api/v1/animals');
        $route->sorting([Sort::asc('name')]);

        $request = $this->makeRequest();
        $strategy = new SortingPopulationStrategy();
        $strategy->populate($request, new RequestPopulationContext($route, new ApivalkRequestDocumentation(), $this->serverRequest()));

        $bag = $request->sorting();
        $this->assertTrue($bag->has('name'));
        $this->assertTrue($bag->get('name')->isDesc());
    }

    public function testOrderByQueryParamWithPlusPrefix(): void
    {
        $this->query['order_by'] = '+name';

        $route = Route::get('/api/v1/animals');

        $request = $this->makeRequest();
        $strategy = new SortingPopulationStrategy();
        $strategy->populate($request, new RequestPopulationContext($route, new ApivalkRequestDocumentation(), $this->serverRequest()));

        $bag = $request->sorting();
        $this->assertTrue($bag->has('name'));
        $this->assertTrue($bag->get('name')->isAsc());
    }

    public function testOrderByQueryParamWithoutPrefix(): void
    {
        $this->query['order_by'] = 'name';

        $route = Route::get('/api/v1/animals');

        $request = $this->makeRequest();
        $strategy = new SortingPopulationStrategy();
        $strategy->populate($request, new RequestPopulationContext($route, new ApivalkRequestDocumentation(), $this->serverRequest()));

        $bag = $request->sorting();
        $this->assertTrue($bag->has('name'));
        $this->assertTrue($bag->get('name')->isAsc());
    }

    public function testMultipleFieldsInOrderBy(): void
    {
        $this->query['order_by'] = '+name,-weight';

        $route = Route::get('/api/v1/animals');

        $request = $this->makeRequest();
        $strategy = new SortingPopulationStrategy();
        $strategy->populate($request, new RequestPopulationContext($route, new ApivalkRequestDocumentation(), $this->serverRequest()));

        $bag = $request->sorting();
        $this->assertTrue($bag->has('name'));
        $this->assertTrue($bag->has('weight'));
        $this->assertTrue($bag->get('name')->isAsc());
        $this->assertTrue($bag->get('weight')->isDesc());
    }

    public function testEmptyOrderByIsIgnored(): void
    {
        $this->query['order_by'] = '';

        $route = Route::get('/api/v1/animals');

        $request = $this->makeRequest();
        $strategy = new SortingPopulationStrategy();
        $strategy->populate($request, new RequestPopulationContext($route, new ApivalkRequestDocumentation(), $this->serverRequest()));

        $this->assertCount(0, $request->sorting());
    }

    public function testNoOrderByLeavesRouteDefaults(): void
    {
        $route = Route::get('/api/v1/animals');
        $route->sorting([Sort::asc('name')]);

        $request = $this->makeRequest();
        $strategy = new SortingPopulationStrategy();
        $strategy->populate($request, new RequestPopulationContext($route, new ApivalkRequestDocumentation(), $this->serverRequest()));

        $this->assertCount(1, $request->sorting());
    }

    public function testUserRequestedSortsIterateBeforeDefaults(): void
    {
        $this->query['order_by'] = '-id';

        $route = Route::get('/api/v1/animals');
        $route->sorting([Sort::desc('created_at'), Sort::asc('id'), Sort::asc('name')]);

        $request = $this->makeRequest();
        $strategy = new SortingPopulationStrategy();
        $strategy->populate($request, new RequestPopulationContext($route, new ApivalkRequestDocumentation(), $this->serverRequest()));

        $fields = [];
        foreach ($request->sorting() as $sort) {
            $fields[] = $sort->getField();
        }

        $this->assertSame(['id', 'created_at', 'name'], $fields);
        $this->assertTrue($request->sorting()->get('id')->isDesc());
    }

    public function testIsRequestedFlagDiscriminatesUserVsDefault(): void
    {
        $this->query['order_by'] = '-id';

        $route = Route::get('/api/v1/animals');
        $route->sorting([Sort::desc('created_at'), Sort::asc('id'), Sort::asc('name')]);

        $request = $this->makeRequest();
        $strategy = new SortingPopulationStrategy();
        $strategy->populate($request, new RequestPopulationContext($route, new ApivalkRequestDocumentation(), $this->serverRequest()));

        $bag = $request->sorting();
        $this->assertTrue($bag->get('id')->isRequested());
        $this->assertFalse($bag->get('created_at')->isRequested());
        $this->assertFalse($bag->get('name')->isRequested());
    }

    public function testGetRequestedReturnsOnlyUserSubmittedSortsInOrder(): void
    {
        $this->query['order_by'] = '-id,+name';

        $route = Route::get('/api/v1/animals');
        $route->sorting([Sort::desc('created_at'), Sort::asc('id'), Sort::asc('name')]);

        $request = $this->makeRequest();
        $strategy = new SortingPopulationStrategy();
        $strategy->populate($request, new RequestPopulationContext($route, new ApivalkRequestDocumentation(), $this->serverRequest()));

        $requested = $request->sorting()->getRequested();

        $this->assertCount(2, $requested);
        $this->assertSame('id', $requested[0]->getField());
        $this->assertTrue($requested[0]->isDesc());
        $this->assertSame('name', $requested[1]->getField());
        $this->assertTrue($requested[1]->isAsc());
    }

    public function testGetRequestedIsEmptyWhenUserOmitsOrderBy(): void
    {
        $route = Route::get('/api/v1/animals');
        $route->sorting([Sort::asc('name')]);

        $request = $this->makeRequest();
        $strategy = new SortingPopulationStrategy();
        $strategy->populate($request, new RequestPopulationContext($route, new ApivalkRequestDocumentation(), $this->serverRequest()));

        $this->assertSame([], $request->sorting()->getRequested());
    }

    private function makeRequest(): AbstractApivalkRequest
    {
        return new class extends AbstractApivalkRequest {
            private SortBag $sortBag;

            public function __construct()
            {
                $this->sortBag = new SortBag();
            }

            public static function getDocumentation(): ApivalkRequestDocumentation
            {
                return new ApivalkRequestDocumentation();
            }

            public function setSortBag(SortBag $bag): void
            {
                $this->sortBag = $bag;
            }

            public function sorting(): SortBag
            {
                return $this->sortBag;
            }
        };
    }
}
