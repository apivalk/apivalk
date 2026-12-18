<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Request\Pagination;

use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Http\Request\Pagination\PagePaginator;

final class PagePaginatorTest extends TestCase
{
    public function testConstruct(): void
    {
        $paginator = new PagePaginator(2, 20);
        $this->assertSame(2, $paginator->getPage());
        $this->assertSame(20, $paginator->getPageSize());
    }

    public function testInvalidValues(): void
    {
        $paginator = new PagePaginator(-1, 0);
        $this->assertSame(0, $paginator->getPage());
        $this->assertSame(50, $paginator->getPageSize());
    }

    public function testDeprecatedGetLimitReturnsThePageSize(): void
    {
        $paginator = new PagePaginator(1, 20);

        $this->assertSame(20, $paginator->getLimit());
    }
}
