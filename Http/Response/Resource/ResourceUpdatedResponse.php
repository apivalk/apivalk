<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Response\Resource;

use apivalk\apivalk\Resource\ResourceModeEnum;
use apivalk\apivalk\Documentation\ApivalkResponseDocumentation;
use apivalk\apivalk\Http\Response\AbstractApivalkResponse;
use apivalk\apivalk\Resource\AbstractResource;

class ResourceUpdatedResponse extends AbstractApivalkResponse
{
    public function __construct(private readonly AbstractResource $resource)
    {
    }

    /**
     * Just a dummy method to satisfy the interface. The documentation will be generated from the resource.
     */
    #[\Override]
    public static function getDocumentation(): ApivalkResponseDocumentation
    {
        return new ApivalkResponseDocumentation();
    }

    #[\Override]
    public static function getStatusCode(): int
    {
        return self::HTTP_200_OK;
    }

    /** @return array<string, mixed> */
    #[\Override]
    public function toArray(): array
    {
        return [
            'data' => $this->resource->toArray(ResourceModeEnum::Update),
        ];
    }
}
