<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Object;

/**
 * Class PathsObject
 *
 * @see     https://swagger.io/specification/#paths-object
 *
 * @package apivalk\apivalk\Documentation\OpenAPI\Object
 */
class PathsObject implements ObjectInterface
{
    public function __construct(private readonly string $url, private readonly PathItemObject $pathItem)
    {
    }

    public function getPathItem(): PathItemObject
    {
        return $this->pathItem;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    #[\Override]
    public function toArray(): array
    {
        return [
            $this->url => array_filter($this->pathItem->toArray())
        ];
    }
}
