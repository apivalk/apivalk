<?php

declare(strict_types=1);

namespace apivalk\apivalk\Security\AuthIdentity;

class JwtAuthIdentity extends AbstractAuthIdentity
{
    /**
     * @param string[] $scopes
     * @param string[] $permissions
     * @param string[] $aud
     */
    public function __construct(
        private readonly ?string $username,
        private readonly ?string $email,
        private readonly ?string $sub,
        private readonly array $scopes,
        private readonly array $permissions,
        array $aud = []
    ) {
        $this->aud = $aud;
    }

    /** @return string[] */
    #[\Override]
    public function getScopes(): array
    {
        return $this->scopes;
    }

    /** @return string[] */
    #[\Override]
    public function getPermissions(): array
    {
        return $this->permissions;
    }

    #[\Override]
    public function isAuthenticated(): bool
    {
        return true;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getSub(): ?string
    {
        return $this->sub;
    }
}
