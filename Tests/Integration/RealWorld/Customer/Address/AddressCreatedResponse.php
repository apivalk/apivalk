<?php

declare(strict_types=1);

namespace Tests\Integration\RealWorld\Customer\Address;

use apivalk\apivalk\Documentation\ApivalkResponseDocumentation;
use apivalk\apivalk\Http\Response\AbstractApivalkResponse;

class AddressCreatedResponse extends AbstractApivalkResponse
{
    /** @param array<string, mixed> $address */
    public function __construct(private readonly array $address)
    {
    }

    public static function getDocumentation(): ApivalkResponseDocumentation
    {
        $doc = new ApivalkResponseDocumentation();
        $doc->setDescription('Create address response');
        return $doc;
    }

    public static function getStatusCode(): int
    {
        return self::HTTP_201_CREATED;
    }

    public function toArray(): array
    {
        return ['data' => $this->address];
    }
}
