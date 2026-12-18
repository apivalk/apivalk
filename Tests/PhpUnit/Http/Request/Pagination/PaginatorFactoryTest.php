<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Request\Pagination;

use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Http\Request\Pagination\PaginatorFactory;
use apivalk\apivalk\Http\Request\AbstractApivalkRequest;
use apivalk\apivalk\Http\Request\Parameter\ParameterBag;
use apivalk\apivalk\Http\Request\Parameter\Parameter;

final class PaginatorFactoryTest extends TestCase
{
    private function createRequestWithQuery(array $queryData): AbstractApivalkRequest
    {
        $queryBag = new ParameterBag();
        foreach ($queryData as $key => $value) {
            $queryBag->set(new Parameter($key, $value, $value));
        }

        $request = $this->createStub(AbstractApivalkRequest::class);

        $request->method('query')->willReturn($queryBag);

        return $request;
    }

    public function testOffset(): void
    {
        $request = $this->createRequestWithQuery(['limit' => 20, 'offset' => 40]);
        $paginator = PaginatorFactory::offset($request);

        $this->assertSame(20, $paginator->getLimit());
        $this->assertSame(40, $paginator->getOffset());
    }

    public function testOffsetDefaults(): void
    {
        $request = $this->createRequestWithQuery([]);
        $paginator = PaginatorFactory::offset($request);

        $this->assertSame(50, $paginator->getLimit());
        $this->assertSame(0, $paginator->getOffset());
    }

    public function testPage(): void
    {
        $request = $this->createRequestWithQuery(['page_size' => 10, 'page' => 3]);
        $paginator = PaginatorFactory::page($request);

        $this->assertSame(10, $paginator->getPageSize());
        $this->assertSame(3, $paginator->getPage());
    }

    public function testPageReadsTheDeprecatedLimitAliasWithoutPageSize(): void
    {
        $paginator = PaginatorFactory::page($this->createRequestWithQuery(['limit' => 10]));

        $this->assertSame(10, $paginator->getPageSize());
    }

    public function testPagePrefersPageSizeOverTheLimitAlias(): void
    {
        $paginator = PaginatorFactory::page($this->createRequestWithQuery(['page_size' => 10, 'limit' => 30]));

        $this->assertSame(10, $paginator->getPageSize());
    }

    public function testPageSizeIsCappedAtTheMaxLimit(): void
    {
        $paginator = PaginatorFactory::page($this->createRequestWithQuery(['page_size' => 200]), 100);

        $this->assertSame(100, $paginator->getPageSize());
    }

    public function testOffsetAndCursorIgnorePageSize(): void
    {
        $request = $this->createRequestWithQuery(['page_size' => 10]);

        $this->assertSame(50, PaginatorFactory::offset($request)->getLimit());
        $this->assertSame(50, PaginatorFactory::cursor($request)->getLimit());
    }

    public function testPageDefaults(): void
    {
        $request = $this->createRequestWithQuery([]);
        $paginator = PaginatorFactory::page($request);

        $this->assertSame(50, $paginator->getPageSize());
        $this->assertSame(1, $paginator->getPage());
    }

    public function testCursor(): void
    {
        $request = $this->createRequestWithQuery(['limit' => 15, 'cursor' => 'abc']);
        $paginator = PaginatorFactory::cursor($request);

        $this->assertSame(15, $paginator->getLimit());
        $this->assertSame('abc', $paginator->getCursor());
    }

    public function testCursorDefaults(): void
    {
        $request = $this->createRequestWithQuery([]);
        $paginator = PaginatorFactory::cursor($request);

        $this->assertSame(50, $paginator->getLimit());
        $this->assertNull($paginator->getCursor());
    }

    public function testResolveLimitMaxLimit(): void
    {
        $request = $this->createRequestWithQuery(['limit' => 200]);
        $paginator = PaginatorFactory::page($request, 100);

        $this->assertSame(100, $paginator->getPageSize());
    }

    public function testAListInsteadOfANumberFallsBackLikeANonNumericValue(): void
    {
        $paginator = PaginatorFactory::offset($this->createRequestWithQuery(['limit' => ['5'], 'offset' => ['40']]));

        $this->assertSame(0, $paginator->getOffset());
        $this->assertSame(1, $paginator->getLimit());
    }
}
