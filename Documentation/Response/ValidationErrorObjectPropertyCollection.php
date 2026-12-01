<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Response;

use apivalk\apivalk\Resource\ResourceModeEnum;
use apivalk\apivalk\Documentation\Property\AbstractPropertyCollection;
use apivalk\apivalk\Documentation\Property\StringProperty;

class ValidationErrorObjectPropertyCollection extends AbstractPropertyCollection
{
    // @phpstan-ignore constructor.unusedParameter (every collection gets its mode; errors look the same in all modes)
    #[\Override]
    public function __construct(ResourceModeEnum $mode)
    {
        $this->addProperty(new StringProperty('key', 'A key identifying the error'));
        $this->addProperty(new StringProperty('message', 'The error message'));
        $this->addProperty(new StringProperty('parameter', 'The parameter that caused the error, if any'));
    }
}
