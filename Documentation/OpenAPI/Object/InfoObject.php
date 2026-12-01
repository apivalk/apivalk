<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Object;

/**
 * Class InfoObject
 *
 * @see     https://swagger.io/specification/#info-object
 *
 * @package apivalk\apivalk\Documentation\OpenAPI\Object
 */
class InfoObject implements ObjectInterface
{
    public function __construct(
        private readonly string $title,
        private readonly string $version,
        private readonly ?string $summary = null,
        private readonly ?string $description = null,
        private readonly ?string $termsOfService = null,
        private readonly ?ContactObject $contact = null,
        private readonly ?LicenseObject $license = null
    ) {
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getSummary(): ?string
    {
        return $this->summary;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getTermsOfService(): ?string
    {
        return $this->termsOfService;
    }

    public function getContact(): ?ContactObject
    {
        return $this->contact;
    }

    public function getLicense(): ?LicenseObject
    {
        return $this->license;
    }

    public function getVersion(): string
    {
        return $this->version;
    }

    #[\Override]
    public function toArray(): array
    {
        return array_filter(
            [
                'title' => $this->title,
                'summary' => $this->summary,
                'version' => $this->version,
                'description' => $this->description,
                'termsOfService' => $this->termsOfService,
                'contact' => $this->contact instanceof ContactObject ? array_filter($this->contact->toArray()) : null,
                'license' => $this->license instanceof LicenseObject ? array_filter($this->license->toArray()) : null,
            ]
        );
    }
}
