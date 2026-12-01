<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Middleware;

use Psr\Http\Message\ServerRequestInterface;
use apivalk\apivalk\Documentation\Response\ValidationErrorObject;
use apivalk\apivalk\Http\Method\HttpMethodEnum;
use PHPUnit\Framework\MockObject\Stub;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Http\Request\File\FileBag;
use apivalk\apivalk\Security\AuthIdentity\AbstractAuthIdentity;
use apivalk\apivalk\Documentation\ApivalkRequestDocumentation;
use apivalk\apivalk\Http\Controller\AbstractApivalkController;
use apivalk\apivalk\Http\i18n\Locale;
use apivalk\apivalk\Http\Request\ApivalkRequestInterface;
use apivalk\apivalk\Http\Request\Parameter\ParameterBag;
use apivalk\apivalk\Http\Response\AbstractApivalkResponse;
use apivalk\apivalk\Http\Response\BadValidationApivalkResponse;
use apivalk\apivalk\Middleware\RequestValidationMiddleware;
use apivalk\apivalk\Router\RateLimit\RateLimitResult;
use apivalk\apivalk\Router\Route\Filter\FilterBag;
use apivalk\apivalk\Router\Route\Sort\Sort;
use apivalk\apivalk\Router\Route\Sort\SortBag;
use apivalk\apivalk\Security\AuthIdentity\GuestAuthIdentity;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class SortingValidationTest extends TestCase
{
    use MiddlewareTestTrait;

    public function testValidSortFieldPassesValidation(): void
    {
        $doc = new ApivalkRequestDocumentation();
        $doc->addAvailableSortField('name');

        $sortBag = new SortBag();
        $sortBag->set(Sort::asc('name'));

        $request = $this->makeRequest($doc, $sortBag);
        $middleware = new RequestValidationMiddleware();

        $response = $this->runMiddleware($middleware, $request, $this->createStub(Route::class));

        $this->assertSame(self::HANDED_ON, $response->getStatusCode());
    }

    public function testInvalidSortFieldFailsValidation(): void
    {
        $doc = new ApivalkRequestDocumentation();
        $doc->addAvailableSortField('name');

        $sortBag = new SortBag();
        $sortBag->set(Sort::asc('hacked_field'));

        $request = $this->makeRequest($doc, $sortBag);
        $middleware = new RequestValidationMiddleware();

        $response = $this->runMiddleware($middleware, $request, $this->createStub(Route::class));

        $this->assertSame(422, $response->getStatusCode());
        $this->assertCount(1, $this->jsonOf($response)['errors']);
        $this->assertSame('order_by[hacked_field]', $this->jsonOf($response)['errors'][0]['parameter']);
        $this->assertSame('sort_field_is_not_allowed', $this->jsonOf($response)['errors'][0]['key']);
        $this->assertSame('Sorting by this field is not allowed.', $this->jsonOf($response)['errors'][0]['message']);
    }

    public function testASortOnARouteWithoutSortingsIsRejected(): void
    {
        $doc = new ApivalkRequestDocumentation();

        $sortBag = new SortBag();
        $sortBag->set(Sort::asc('anything'));

        $request = $this->makeRequest($doc, $sortBag);
        $middleware = new RequestValidationMiddleware();

        $response = $this->runMiddleware($middleware, $request, $this->createStub(Route::class));

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame('order_by[anything]', $this->jsonOf($response)['errors'][0]['parameter']);
    }

    public function testMultipleInvalidSortFieldsProduceMultipleErrors(): void
    {
        $doc = new ApivalkRequestDocumentation();
        $doc->addAvailableSortField('name');

        $sortBag = new SortBag();
        $sortBag->set(Sort::asc('bad1'));
        $sortBag->set(Sort::asc('bad2'));

        $request = $this->makeRequest($doc, $sortBag);
        $middleware = new RequestValidationMiddleware();

        $response = $this->runMiddleware($middleware, $request, $this->createStub(Route::class));

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame(
            ['order_by[bad1]', 'order_by[bad2]'],
            array_column($this->jsonOf($response)['errors'], 'parameter')
        );
    }

    private function makeRequest(ApivalkRequestDocumentation $doc, SortBag $sortBag): ApivalkRequestInterface
    {
        return new class($doc, $sortBag) implements ApivalkRequestInterface {
            private static $d;
            private static $sb;

            public function __construct($d, $sb)
            {
                self::$d = $d;
                self::$sb = $sb;
            }

            public static function getDocumentation(): ApivalkRequestDocumentation
            {
                return self::$d;
            }

            public function populate(Route $route, ApivalkRequestDocumentation $doc, ServerRequestInterface $serverRequest): void
            {
            }

            public function getRuntimeDocumentation(): ApivalkRequestDocumentation
            {
                return self::$d;
            }

            public function getMethod(): HttpMethodEnum
            {
                return HttpMethodEnum::Get;
            }

            public function header(): ParameterBag { return new ParameterBag(); }
            public function query(): ParameterBag { return new ParameterBag(); }
            public function body(): ParameterBag { return new ParameterBag(); }
            public function path(): ParameterBag { return new ParameterBag(); }

            public function file(): FileBag
            {
                return new FileBag();
            }

            public function getAuthIdentity(): GuestAuthIdentity
            {
                return new GuestAuthIdentity([]);
            }

            public function setAuthIdentity(AbstractAuthIdentity $i): void {}

            public function getIp(): string { return '127.0.0.1'; }

            public function getServerRequest(): ServerRequestInterface
            {
                throw new \LogicException('not used by this test');
            }

            public function setServerRequest(ServerRequestInterface $serverRequest): void
            {
            }

            public function getApivalkTraceId(): string
            {
                return 'test-trace-id';
            }

            public function setApivalkTraceId(string $apivalkTraceId): void
            {
            }

            public function setIp(?string $ip): void
            {
            }

            public function getRateLimitResult(): ?RateLimitResult { return null; }
            public function setRateLimitResult(RateLimitResult $r): void {}

            public function getLocale(): Locale { return Locale::en(); }
            public function setLocale(Locale $l): void {}

            public function sorting(): SortBag { return self::$sb; }
            public function filtering(): FilterBag { return new FilterBag(); }
            public function paginator(): null { return null; }
        };
    }
}
