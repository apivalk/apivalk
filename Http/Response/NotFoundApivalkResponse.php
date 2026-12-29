<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Response;

use apivalk\apivalk\Documentation\ApivalkResponseDocumentation;
use apivalk\apivalk\Documentation\Response\ErrorObject;

class NotFoundApivalkResponse extends AbstractApivalkResponse
{
    private string $errorMessage = 'Not found';

    #[\Override]
    public static function getDocumentation(): ApivalkResponseDocumentation
    {
        $responseDocumentation = new ApivalkResponseDocumentation();

        $responseDocumentation->setDescription('Not found');
        $responseDocumentation->addProperty(new ErrorObject());

        return $responseDocumentation;
    }

    #[\Override]
    public static function getStatusCode(): int
    {
        return self::HTTP_404_NOT_FOUND;
    }

    public function setErrorMessage(string $errorMessage): self
    {
        $this->errorMessage = $errorMessage;

        return $this;
    }

    #[\Override]
    public function toArray(): array
    {
        return [
            'error' => ErrorObject::create('not_found', $this->errorMessage)->toArray(),
        ];
    }
}
