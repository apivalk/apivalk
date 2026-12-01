<?php

declare(strict_types=1);

namespace apivalk\apivalk\Router\Route\Pagination;

class Pagination
{
    private int $maxLimit = 100;

    public function __construct(private readonly PaginationTypeEnum $type)
    {
    }

    public static function cursor(): self
    {
        return new self(PaginationTypeEnum::Cursor);
    }

    public static function offset(): self
    {
        return new self(PaginationTypeEnum::Offset);
    }

    public static function page(): self
    {
        return new self(PaginationTypeEnum::Page);
    }

    public function setMaxLimit(int $maxLimit): self
    {
        $this->maxLimit = $maxLimit;

        return $this;
    }

    public function getMaxLimit(): int
    {
        return $this->maxLimit;
    }

    public function getType(): PaginationTypeEnum
    {
        return $this->type;
    }
}
