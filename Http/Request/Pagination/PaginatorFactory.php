<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Request\Pagination;

use apivalk\apivalk\Http\Request\AbstractApivalkRequest;

class PaginatorFactory
{
    public static function offset(AbstractApivalkRequest $apivalkRequest, int $maxLimit = 100): OffsetPaginator
    {
        $limit = self::resolveLimit($apivalkRequest, $maxLimit);
        $offset = 0;

        if ($apivalkRequest->query()->has('offset')) {
            $offset = max(0, self::queryInt($apivalkRequest, 'offset'));
        }

        return new OffsetPaginator($offset, $limit);
    }

    public static function cursor(AbstractApivalkRequest $apivalkRequest, int $maxLimit = 100): CursorPaginator
    {
        $limit = self::resolveLimit($apivalkRequest, $maxLimit);

        $cursor = null;

        if ($apivalkRequest->query()->has('cursor')) {
            $value = $apivalkRequest->query()->get('cursor')?->getValue();
            $cursor = \is_scalar($value) && (string)$value !== '' ? (string)$value : null;
        }

        return new CursorPaginator($cursor, $limit);
    }

    public static function page(AbstractApivalkRequest $apivalkRequest, int $maxLimit = 100): PagePaginator
    {
        // `limit` is the deprecated alias of `page_size`, removed in 5.0 (#194).
        $pageSizeParameter = $apivalkRequest->query()->has('page_size') ? 'page_size' : 'limit';
        $pageSize = self::resolveLimit($apivalkRequest, $maxLimit, $pageSizeParameter);
        $page = 1;

        if ($apivalkRequest->query()->has('page')) {
            $page = max(1, self::queryInt($apivalkRequest, 'page'));
        }

        return new PagePaginator($page, $pageSize);
    }

    private static function resolveLimit(
        AbstractApivalkRequest $apivalkRequest,
        int $maxLimit,
        string $parameter = 'limit'
    ): int {
        $maxLimit = max(1, $maxLimit);

        if ($apivalkRequest->query()->has($parameter)) {
            return min($maxLimit, max(1, self::queryInt($apivalkRequest, $parameter)));
        }

        return min(50, $maxLimit);
    }

    /**
     * Non-numeric input counts as 0 like the plain (int) cast did; the validation middleware reports it.
     */
    private static function queryInt(AbstractApivalkRequest $apivalkRequest, string $name): int
    {
        $value = $apivalkRequest->query()->get($name)?->getValue();

        return \is_numeric($value) ? (int)$value : 0;
    }
}
