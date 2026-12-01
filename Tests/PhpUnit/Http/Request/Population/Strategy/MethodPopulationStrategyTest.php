<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Request\Population\Strategy;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Documentation\ApivalkRequestDocumentation;
use apivalk\apivalk\Http\Request\AbstractApivalkRequest;
use apivalk\apivalk\Http\Request\Population\RequestPopulationContext;
use apivalk\apivalk\Http\Request\Population\Strategy\MethodPopulationStrategy;
use apivalk\apivalk\Router\Route\Route;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

final class MethodPopulationStrategyTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $query = [];

    /** @var array<string, string> */
    private array $serverParams = [];

    private function serverRequest(): ServerRequest
    {
        return new ServerRequest('GET', '/', [], null, '1.1', $this->serverParams)->withQueryParams($this->query);
    }

    public function testSetsMethodFromRoute(): void
    {
        $route = Route::get('/api/v1/animals');

        $request = $this->makeRequest();
        $strategy = new MethodPopulationStrategy();
        $strategy->populate($request, new RequestPopulationContext($route, new ApivalkRequestDocumentation(), $this->serverRequest()));

        $this->assertInstanceOf(HttpMethodEnum::class, $request->getMethod());
        $this->assertInstanceOf($route->getMethod()::class, $request->getMethod());
    }

    private function makeRequest(): AbstractApivalkRequest
    {
        return new class extends AbstractApivalkRequest {
            private ?HttpMethodEnum $method = null;

            public static function getDocumentation(): ApivalkRequestDocumentation
            {
                return new ApivalkRequestDocumentation();
            }

            public function setMethod(HttpMethodEnum $method): void
            {
                $this->method = $method;
            }

            public function getMethod(): HttpMethodEnum
            {
                return $this->method;
            }
        };
    }
}
