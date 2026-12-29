<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Response;

use apivalk\apivalk\Documentation\ApivalkResponseDocumentation;
use apivalk\apivalk\Documentation\Response\ErrorObject;

class TooManyRequestsApivalkResponse extends AbstractApivalkResponse
{
    #[\Override]
    public static function getDocumentation(): ApivalkResponseDocumentation
    {
        $responseDocumentation = new ApivalkResponseDocumentation();

        $responseDocumentation->setDescription('Too many requests');
        $responseDocumentation->addProperty(new ErrorObject());

        return $responseDocumentation;
    }

    #[\Override]
    public static function getStatusCode(): int
    {
        return self::HTTP_429_TOO_MANY_REQUESTS;
    }

    #[\Override]
    public function toArray(): array
    {
        return [
            'error' => ErrorObject::create('too_many_requests', 'Too many requests')->toArray(),
        ];
    }
}
