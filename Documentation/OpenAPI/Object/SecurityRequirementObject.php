<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Object;

/**
 * Class SecurityRequirementObject
 *
 * @see     https://swagger.io/specification/#security-requirement-object
 *
 * @package apivalk\apivalk\Documentation\OpenAPI\Object
 */
class SecurityRequirementObject implements ObjectInterface
{
    /**
     * @param string|null $securitySchemeName Null means "no security required" (OpenAPI {})
     * @param string[]    $scopes
     */
    public function __construct(
        private readonly ?string $securitySchemeName = null,
        private readonly array $scopes = []
    ) {
    }

    public function getSecuritySchemeName(): ?string
    {
        return $this->securitySchemeName;
    }

    public function isPublicEndpoint(): bool
    {
        return $this->securitySchemeName === null;
    }

    /** @return string[] */
    public function getScopes(): array
    {
        return $this->scopes;
    }

    #[\Override]
    public function toArray(): array
    {
        if ($this->securitySchemeName === null) {
            return [];
        }

        $scopes = [];

        foreach ($this->scopes as $scope) {
            $scopes[] = $scope;
        }

        return [
            $this->securitySchemeName => $scopes
        ];
    }
}
