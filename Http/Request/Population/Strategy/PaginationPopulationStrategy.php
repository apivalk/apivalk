<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Request\Population\Strategy;

use apivalk\apivalk\Http\Request\AbstractApivalkRequest;
use apivalk\apivalk\Http\Request\Pagination\PaginatorFactory;
use apivalk\apivalk\Http\Request\Population\RequestPopulationContext;
use apivalk\apivalk\Router\Route\Pagination\Pagination;
use apivalk\apivalk\Router\Route\Pagination\PaginationTypeEnum;

class PaginationPopulationStrategy implements PopulationStrategyInterface
{
    #[\Override]
    public function populate(AbstractApivalkRequest $request, RequestPopulationContext $context): void
    {
        $pagination = $context->getRoute()->getPagination();

        if (!$pagination instanceof Pagination) {
            return;
        }

        switch ($pagination->getType()) {
            case PaginationTypeEnum::Offset:
                $request->setPaginator(PaginatorFactory::offset($request, $pagination->getMaxLimit()));
                break;
            case PaginationTypeEnum::Cursor:
                $request->setPaginator(PaginatorFactory::cursor($request, $pagination->getMaxLimit()));
                break;
            case PaginationTypeEnum::Page:
                $request->setPaginator(PaginatorFactory::page($request, $pagination->getMaxLimit()));
                break;
        }
    }
}
