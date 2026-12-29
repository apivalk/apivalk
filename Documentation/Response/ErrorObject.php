<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Response;

use apivalk\apivalk\Resource\ResourceModeEnum;
use apivalk\apivalk\Documentation\Property\AbstractObjectProperty;
use apivalk\apivalk\Documentation\Property\AbstractPropertyCollection;

class ErrorObject extends AbstractObjectProperty
{
    private string $errorKey;
    private string $message;

    final public function __construct()
    {
        parent::__construct('error', 'Error');
    }

    public static function create(string $errorKey, string $message): self
    {
        $errorObject = new self();
        $errorObject->populate($errorKey, $message);

        return $errorObject;
    }

    public function populate(string $errorKey, string $message): void
    {
        $this->errorKey = $errorKey;
        $this->message = $message;
    }

    public function getErrorKey(): string
    {
        return $this->errorKey;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    #[\Override]
    public function getPropertyCollection(): AbstractPropertyCollection
    {
        return new ErrorObjectPropertyCollection(ResourceModeEnum::View);
    }

    /** @return array{key: string, message: string} */
    #[\Override]
    public function toArray(): array
    {
        return [
            'key' => $this->errorKey,
            'message' => $this->message,
        ];
    }
}
