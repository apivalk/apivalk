<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation;

class FileResponseDocumentation extends ApivalkResponseDocumentation
{
    public function __construct(
        private readonly string $mediaType = 'application/octet-stream',
        ?string $description = null
    ) {
        if ($description !== null) {
            $this->setDescription($description);
        }
    }

    public function getMediaType(): string
    {
        return $this->mediaType;
    }
}
