<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Object;

/**
 * Class OAuthFlowsObject
 *
 * @see     https://swagger.io/specification/#oauth-flows-object
 *
 * @package apivalk\apivalk\Documentation\OpenAPI\Object
 */
class OAuthFlowsObject
{
    public function __construct(
        private readonly ?OAuthFlowObject $implicit,
        private readonly ?OAuthFlowObject $password,
        private readonly ?OAuthFlowObject $clientCredentials,
        private readonly ?OAuthFlowObject $authorizationCode
    ) {
    }

    public function getImplicit(): ?OAuthFlowObject
    {
        return $this->implicit;
    }

    public function getPassword(): ?OAuthFlowObject
    {
        return $this->password;
    }

    public function getClientCredentials(): ?OAuthFlowObject
    {
        return $this->clientCredentials;
    }

    public function getAuthorizationCode(): ?OAuthFlowObject
    {
        return $this->authorizationCode;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return array_filter(
            [
                'implicit' =>
                    $this->implicit instanceof OAuthFlowObject ? array_filter($this->implicit->toArray()) : null,
                'password' =>
                    $this->password instanceof OAuthFlowObject ? array_filter($this->password->toArray()) : null,
                'clientCredentials' =>
                    $this->clientCredentials instanceof OAuthFlowObject
                        ? array_filter($this->clientCredentials->toArray())
                        : null,
                'authorizationCode' =>
                    $this->authorizationCode instanceof OAuthFlowObject
                        ? array_filter($this->authorizationCode->toArray())
                        : null,
            ]
        );
    }
}
