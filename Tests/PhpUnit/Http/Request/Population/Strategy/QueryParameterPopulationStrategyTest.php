<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Request\Population\Strategy;

use apivalk\apivalk\Http\Request\Parameter\Parameter;
use apivalk\apivalk\Documentation\ApivalkRequestDocumentation;
use apivalk\apivalk\Documentation\Property\StringProperty;
use apivalk\apivalk\Http\Request\AbstractApivalkRequest;
use apivalk\apivalk\Http\Request\Parameter\ParameterBag;
use apivalk\apivalk\Http\Request\Population\RequestPopulationContext;
use apivalk\apivalk\Http\Request\Population\Strategy\QueryParameterPopulationStrategy;
use apivalk\apivalk\Router\Route\Route;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

final class QueryParameterPopulationStrategyTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $query = [];

    /** @var array<string, string> */
    private array $serverParams = [];

    private function serverRequest(): ServerRequest
    {
        return new ServerRequest('GET', '/', [], null, '1.1', $this->serverParams)->withQueryParams($this->query);
    }

    public function testKnownQueryPropertyIsPopulated(): void
    {
        $this->query['search'] = 'cat';

        $doc = new ApivalkRequestDocumentation();
        $doc->addQueryProperty(new StringProperty('search'));

        $route = Route::get('/api/v1/animals');

        $request = $this->makeRequest();
        $strategy = new QueryParameterPopulationStrategy();
        $strategy->populate($request, new RequestPopulationContext($route, $doc, $this->serverRequest()));

        $this->assertInstanceOf(Parameter::class, $request->query()->get('search'));
        $this->assertSame('cat', $request->query()->get('search')->getValue());
    }

    public function testUnknownQueryParameterIsIgnored(): void
    {
        $this->query['unknown'] = 'foo';

        $route = Route::get('/api/v1/animals');

        $request = $this->makeRequest();
        $strategy = new QueryParameterPopulationStrategy();
        $strategy->populate($request, new RequestPopulationContext($route, new ApivalkRequestDocumentation(), $this->serverRequest()));

        $this->assertNull($request->query()->get('unknown'));
    }

    public function testOrderByIsNoLongerHandledByQueryBag(): void
    {
        $this->query['order_by'] = 'name';

        $route = Route::get('/api/v1/animals');

        $request = $this->makeRequest();
        $strategy = new QueryParameterPopulationStrategy();
        $strategy->populate($request, new RequestPopulationContext($route, new ApivalkRequestDocumentation(), $this->serverRequest()));

        $this->assertNull($request->query()->get('order_by'));
    }

    private function makeRequest(): AbstractApivalkRequest
    {
        return new class extends AbstractApivalkRequest {
            private ParameterBag $queryBag;

            public function __construct()
            {
                $this->queryBag = new ParameterBag();
            }

            public static function getDocumentation(): ApivalkRequestDocumentation
            {
                return new ApivalkRequestDocumentation();
            }

            public function setQueryParameterBag(ParameterBag $bag): void
            {
                $this->queryBag = $bag;
            }

            public function query(): ParameterBag
            {
                return $this->queryBag;
            }
        };
    }
}
