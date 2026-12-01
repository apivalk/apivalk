<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Request\Population\Strategy;

use apivalk\apivalk\Http\Request\AbstractApivalkRequest;
use apivalk\apivalk\Http\Request\File\FileBagFactory;
use apivalk\apivalk\Http\Request\Population\RequestPopulationContext;

class FilePopulationStrategy implements PopulationStrategyInterface
{
    #[\Override]
    public function populate(AbstractApivalkRequest $request, RequestPopulationContext $context): void
    {
        $request->setFileBag(FileBagFactory::create($context->getServerRequest()));
    }
}
