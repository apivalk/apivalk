<?php

declare(strict_types=1);

namespace apivalk\apivalk\Security\AuthIdentity;

class GuestAuthIdentity extends AbstractAuthIdentity
{
    /** @param string[] $scopes */
    public function __construct(private readonly array $scopes = [])
    {
    }

    /** @return string[] */
    #[\Override]
    public function getScopes(): array
    {
        return $this->scopes;
    }

    #[\Override]
    public function isAuthenticated(): bool
    {
        return false;
    }

    #[\Override]
    public function getPermissions(): array
    {
        return [];
    }
}
