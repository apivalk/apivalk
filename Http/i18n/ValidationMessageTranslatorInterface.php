<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\i18n;

use apivalk\apivalk\Documentation\Property\Validator\ValidatorResult;

interface ValidationMessageTranslatorInterface
{
    /**
     * `getError()` is a `ValidationErrorEnum` case for apivalk's own errors, unknown sort fields
     * (`SortFieldIsNotAllowed`) included, and a string for keys a custom validator defines.
     * `getLocalizedErrorMessage()` returns the English message apivalk sends without a translator.
     */
    public function translate(ValidatorResult $validatorResult, Locale $locale): string;
}
