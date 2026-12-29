<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Response;

use apivalk\apivalk\Documentation\ApivalkResponseDocumentation;
use apivalk\apivalk\Documentation\Response\ErrorObject;

class MethodNotAllowedApivalkResponse extends AbstractApivalkResponse
{
    #[\Override]
    public static function getDocumentation(): ApivalkResponseDocumentation
    {
        $responseDocumentation = new ApivalkResponseDocumentation();

        $responseDocumentation->setDescription('Method not allowed');
        $responseDocumentation->addProperty(new ErrorObject());

        return $responseDocumentation;
    }

    #[\Override]
    public static function getStatusCode(): int
    {
        return self::HTTP_405_METHOD_NOT_ALLOWED;
    }

    #[\Override]
    public function toArray(): array
    {
        return [
            'error' => ErrorObject::create('method_not_allowed', 'Method not allowed')->toArray(),
        ];
    }
}
