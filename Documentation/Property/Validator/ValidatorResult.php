<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Property\Validator;

class ValidatorResult
{
    /**
     * @param ValidationErrorEnum|string|null $errorKey a case for apivalk's own errors, a string for keys a custom
     *                                                  validator defines
     */
    public function __construct(
        private readonly bool $success,
        private readonly ValidationErrorEnum|string|null $errorKey = null
    ) {
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function getError(): ValidationErrorEnum|string|null
    {
        return $this->errorKey;
    }

    /** The key as clients receive it in a validation error. */
    public function getErrorKey(): ?string
    {
        return $this->errorKey instanceof ValidationErrorEnum ? $this->errorKey->value : $this->errorKey;
    }

    public function getLocalizedErrorMessage(): string
    {
        return $this->errorKey instanceof ValidationErrorEnum ? $this->errorKey->message() : ($this->errorKey ?? '');
    }
}
