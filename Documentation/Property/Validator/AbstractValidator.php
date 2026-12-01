<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Property\Validator;

use apivalk\apivalk\Documentation\Property\AbstractProperty;
use apivalk\apivalk\Http\Request\Parameter\Parameter;

abstract class AbstractValidator
{
    #[\NoDiscard]
    abstract public function validate(Parameter $parameter): ValidatorResult;

    public function __construct(private readonly AbstractProperty $property)
    {
    }

    public function getProperty(): AbstractProperty
    {
        return $this->property;
    }
}
