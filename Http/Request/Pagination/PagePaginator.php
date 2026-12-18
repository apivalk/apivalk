<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Request\Pagination;

class PagePaginator
{
    private readonly int $page;
    private readonly int $pageSize;

    public function __construct(int $page, int $limit)
    {
        if ($page < 0) {
            $page = 0;
        }

        if ($limit <= 0) {
            $limit = 50;
        }

        $this->page = $page;
        $this->pageSize = $limit;
    }

    public function getPage(): int
    {
        return $this->page;
    }

    public function getPageSize(): int
    {
        return $this->pageSize;
    }

    /**
     * @deprecated since 4.1, removed in 5.0: use getPageSize(). See https://github.com/apivalk/apivalk/issues/194
     */
    public function getLimit(): int
    {
        return $this->getPageSize();
    }
}
