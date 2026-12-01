<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Request\Population\Strategy;

use apivalk\apivalk\Http\Request\AbstractApivalkRequest;
use apivalk\apivalk\Http\Request\Population\RequestPopulationContext;

class MethodPopulationStrategy implements PopulationStrategyInterface
{
    #[\Override]
    public function populate(AbstractApivalkRequest $request, RequestPopulationContext $context): void
    {
        $request->setMethod($context->getRoute()->getMethod());
    }
}
