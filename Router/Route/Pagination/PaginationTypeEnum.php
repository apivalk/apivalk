<?php

declare(strict_types=1);

namespace apivalk\apivalk\Router\Route\Pagination;

enum PaginationTypeEnum: string
{
    case Cursor = 'cursor';
    case Offset = 'offset';
    case Page = 'page';
}
