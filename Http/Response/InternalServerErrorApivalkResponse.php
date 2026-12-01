<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Response;

use apivalk\apivalk\Documentation\ApivalkResponseDocumentation;
use apivalk\apivalk\Documentation\Property\StringProperty;

class InternalServerErrorApivalkResponse extends AbstractApivalkResponse
{
    private string $errorMessage = "We've run into an unknown error, please try again later.";
    /** @var array<string, mixed> */
    private array $context = [];

    #[\Override]
    public static function getDocumentation(): ApivalkResponseDocumentation
    {
        $responseDocumentation = new ApivalkResponseDocumentation();

        $responseDocumentation->setDescription('Internal server error');
        $responseDocumentation->addProperty(new StringProperty('error', 'Error message'));

        return $responseDocumentation;
    }

    #[\Override]
    public static function getStatusCode(): int
    {
        return self::HTTP_500_INTERNAL_SERVER_ERROR;
    }

    public function setErrorMessage(string $errorMessage): self
    {
        $this->errorMessage = $errorMessage;

        return $this;
    }

    /** @param array<string, mixed> $context */
    public function setContext(array $context): void
    {
        $this->context = $context;
    }

    #[\Override]
    public function toArray(): array
    {
        $response = [
            'error' => $this->errorMessage,
        ];

        if ($this->context !== []) {
            $response['context'] = $this->context;
        }

        return $response;
    }
}
