<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Router\Route\Pagination;

use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Router\Route\Pagination\Pagination;
use apivalk\apivalk\Router\Route\Pagination\PaginationTypeEnum;

final class PaginationTest extends TestCase
{
    public function testCursor(): void
    {
        $pagination = Pagination::cursor();
        $this->assertSame(PaginationTypeEnum::Cursor, $pagination->getType());
    }

    public function testOffset(): void
    {
        $pagination = Pagination::offset();
        $this->assertSame(PaginationTypeEnum::Offset, $pagination->getType());
    }

    public function testPage(): void
    {
        $pagination = Pagination::page();
        $this->assertSame(PaginationTypeEnum::Page, $pagination->getType());
    }

    public function testMaxLimit(): void
    {
        $pagination = Pagination::page();
        $this->assertSame(100, $pagination->getMaxLimit());
        
        $pagination->setMaxLimit(500);
        $this->assertSame(500, $pagination->getMaxLimit());
    }
}
