<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Response;

use apivalk\apivalk\Documentation\ApivalkResponseDocumentation;
use apivalk\apivalk\Documentation\Response\ErrorObject;

class ForbiddenApivalkResponse extends AbstractApivalkResponse
{
    #[\Override]
    public static function getDocumentation(): ApivalkResponseDocumentation
    {
        $responseDocumentation = new ApivalkResponseDocumentation();

        $responseDocumentation->setDescription('Forbidden');
        $responseDocumentation->addProperty(new ErrorObject());

        return $responseDocumentation;
    }

    #[\Override]
    public static function getStatusCode(): int
    {
        return self::HTTP_403_FORBIDDEN;
    }

    #[\Override]
    public function toArray(): array
    {
        return [
            'error' => ErrorObject::create('forbidden', 'Forbidden')->toArray(),
        ];
    }
}
