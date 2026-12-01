<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Object;

/**
 * Class OAuthFlowObject
 *
 * @see     https://swagger.io/specification/#oauth-flow-object
 *
 * @package apivalk\apivalk\Documentation\OpenAPI\Object
 */
class OAuthFlowObject implements ObjectInterface
{
    public function __construct(
        private readonly string $authorizationUrl,
        private readonly string $tokenUrl,
        private readonly ?string $refreshUrl = null,
        /** @var array<string, string> */
        private readonly array $scopes = []
    )
    {
    }

    public function getAuthorizationUrl(): string
    {
        return $this->authorizationUrl;
    }

    public function getTokenUrl(): string
    {
        return $this->tokenUrl;
    }

    public function getRefreshUrl(): ?string
    {
        return $this->refreshUrl;
    }

    /** @return array<string, string> */
    public function getScopes(): array
    {
        return $this->scopes;
    }

    #[\Override]
    public function toArray(): array
    {
        $result = [
            'authorizationUrl' => $this->authorizationUrl,
            'tokenUrl' => $this->tokenUrl,
            'scopes' => $this->scopes
        ];

        if ($this->refreshUrl !== null) {
            $result['refreshUrl'] = $this->refreshUrl;
        }

        return $result;
    }
}
