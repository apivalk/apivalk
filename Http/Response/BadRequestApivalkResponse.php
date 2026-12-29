<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Response;

use apivalk\apivalk\Documentation\ApivalkResponseDocumentation;
use apivalk\apivalk\Documentation\Response\ErrorObject;

class BadRequestApivalkResponse extends AbstractApivalkResponse
{
    private string $errorMessage = 'Bad request';

    #[\Override]
    public static function getDocumentation(): ApivalkResponseDocumentation
    {
        $responseDocumentation = new ApivalkResponseDocumentation();

        $responseDocumentation->setDescription('Bad request');
        $responseDocumentation->addProperty(new ErrorObject());

        return $responseDocumentation;
    }

    #[\Override]
    public static function getStatusCode(): int
    {
        return self::HTTP_400_BAD_REQUEST;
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
            'error' => ErrorObject::create('bad_request', $this->errorMessage)->toArray(),
        ];
    }
}
