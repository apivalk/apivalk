<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Response\Pagination;

use apivalk\apivalk\Documentation\Property\IntegerFormatEnum;
use apivalk\apivalk\Documentation\Property\BooleanProperty;
use apivalk\apivalk\Documentation\Property\IntegerProperty;

class OffsetPaginationResponse implements PaginationResponseInterface
{
    public function __construct(
        private readonly int $limit,
        private readonly int $offset,
        private readonly bool $hasMore,
        private readonly ?int $total = null
    ) {
    }

    public function getLimit(): int
    {
        return $this->limit;
    }

    public function getOffset(): int
    {
        return $this->offset;
    }

    public function getTotal(): ?int
    {
        return $this->total;
    }

    public function isHasMore(): bool
    {
        return $this->hasMore;
    }

    /** @return array{limit: int, offset: int, total?: int, has_more: bool} */
    #[\Override]
    public function toArray(): array
    {
        return array_filter(
            [
                'limit' => $this->limit,
                'offset' => $this->offset,
                'total' => $this->total,
                'has_more' => $this->hasMore,
            ],
            static fn(int|bool|null $value): bool => $value !== null
        );
    }

    #[\Override]
    public static function getResponseDocumentationProperties(): array
    {
        $properties = [];

        $limit = new IntegerProperty(
            'limit',
            'Maximum number of items returned in this response.',
            IntegerFormatEnum::Int64
        );
        $limit->setExample('10');

        $offset = new IntegerProperty(
            'offset',
            'Number of items skipped before this result set.',
            IntegerFormatEnum::Int64
        );
        $offset->setExample('0');
        $offset->setMinimumValue(0);

        $total = new IntegerProperty(
            'total',
            'Total number of items available.',
            IntegerFormatEnum::Int64
        );
        $total->setExample('57');

        $hasMore = new BooleanProperty(
            'has_more',
            'Indicates whether more items are available after this result set.',
            true
        );
        $hasMore->setExample('true');

        $properties[] = $limit;
        $properties[] = $offset;
        $properties[] = $total;
        $properties[] = $hasMore;

        return $properties;
    }
}
