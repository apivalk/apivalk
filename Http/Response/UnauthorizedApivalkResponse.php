<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Response;

use apivalk\apivalk\Documentation\ApivalkResponseDocumentation;
use apivalk\apivalk\Documentation\Property\StringProperty;

class UnauthorizedApivalkResponse extends AbstractApivalkResponse
{
    #[\Override]
    public static function getDocumentation(): ApivalkResponseDocumentation
    {
        $responseDocumentation = new ApivalkResponseDocumentation();

        $responseDocumentation->setDescription('Unauthorized');
        $responseDocumentation->addProperty(new StringProperty('error', 'Error message'));

        return $responseDocumentation;
    }

    #[\Override]
    public static function getStatusCode(): int
    {
        return self::HTTP_401_UNAUTHORIZED;
    }

    #[\Override]
    public function toArray(): array
    {
        return [
            'error' => 'Unauthorized'
        ];
    }
}
