<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Request\Pagination;

class CursorPaginator
{
    private readonly int $limit;

    public function __construct(private readonly ?string $cursor, int $limit)
    {
        if ($limit <= 0) {
            $limit = 50;
        }
        $this->limit = $limit;
    }

    public function getCursor(): ?string
    {
        return $this->cursor;
    }

    public function getLimit(): int
    {
        return $this->limit;
    }
}
