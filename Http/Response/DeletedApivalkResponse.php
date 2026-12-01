<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Response;

use apivalk\apivalk\Documentation\ApivalkResponseDocumentation;

class DeletedApivalkResponse extends AbstractApivalkResponse
{
    #[\Override]
    public static function getDocumentation(): ApivalkResponseDocumentation
    {
        $responseDocumentation = new ApivalkResponseDocumentation();

        $responseDocumentation->setDescription('Deleted');

        return $responseDocumentation;
    }

    #[\Override]
    public static function getStatusCode(): int
    {
        return self::HTTP_204_NO_CONTENT;
    }

    #[\Override]
    public function toArray(): array
    {
        return [];
    }
}
