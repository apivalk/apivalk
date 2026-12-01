<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Response\Pagination;

use apivalk\apivalk\Documentation\Property\IntegerFormatEnum;
use apivalk\apivalk\Documentation\Property\AbstractProperty;
use apivalk\apivalk\Documentation\Property\BooleanProperty;
use apivalk\apivalk\Documentation\Property\IntegerProperty;

class PagePaginationResponse implements PaginationResponseInterface
{
    public function __construct(
        private readonly int $page,
        private readonly int $pageSize,
        private readonly bool $hasMore,
        private readonly ?int $totalPages = null
    ) {
    }

    /** @return array{page: int, total_pages?: int, page_size: int, has_more: bool} */
    #[\Override]
    public function toArray(): array
    {
        return array_filter(
            [
                'page' => $this->page,
                'total_pages' => $this->totalPages,
                'page_size' => $this->pageSize,
                'has_more' => $this->hasMore,
            ],
            static fn(int|bool|null $value): bool => $value !== null
        );
    }

    /** @return AbstractProperty[] */
    #[\Override]
    public static function getResponseDocumentationProperties(): array
    {
        $properties = [];

        $pageProperty = new IntegerProperty(
            'page',
            'Current page number (starting from 1).',
            IntegerFormatEnum::Int64
        );
        $pageProperty->setExample('1');

        $totalPagesProperty = new IntegerProperty(
            'total_pages',
            'Total number of available pages.',
            IntegerFormatEnum::Int64
        );
        $totalPagesProperty->setExample('5');

        $pageSizeProperty = new IntegerProperty(
            'page_size',
            'Number of items returned per page.',
            IntegerFormatEnum::Int64
        );
        $pageSizeProperty->setExample('10');

        $hasMoreProperty = new BooleanProperty(
            'has_more',
            'Indicates whether more pages are available after the current page.',
            true
        );
        $hasMoreProperty->setExample('true');

        $properties[] = $pageProperty;
        $properties[] = $totalPagesProperty;
        $properties[] = $pageSizeProperty;
        $properties[] = $hasMoreProperty;

        return $properties;
    }
}
