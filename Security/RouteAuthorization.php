<?php

declare(strict_types=1);

namespace apivalk\apivalk\Security;

class RouteAuthorization
{
    /** @var string[] */
    private readonly array $requiredScopes;
    /** @var string[] */
    private readonly array $requiredPermissions;

    /**
     * @param string[]|null $scopes
     * @param string[]|null $permissions
     */
    public function __construct(
        private readonly string $securitySchemeName,
        ?array $scopes = null,
        ?array $permissions = null
    ) {
        $this->requiredScopes = $scopes ?? [];
        $this->requiredPermissions = $permissions ?? [];
    }

    public function getSecuritySchemeName(): string
    {
        return $this->securitySchemeName;
    }

    /**
     * @return string[]
     */
    public function getRequiredScopes(): array
    {
        return $this->requiredScopes;
    }

    /**
     * @return string[]
     */
    public function getRequiredPermissions(): array
    {
        return $this->requiredPermissions;
    }
}
