<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Object;

/**
 * Class SecuritySchemeObject
 *
 * @see     https://swagger.io/specification/#security-scheme-object
 * @see     https://github.com/OAI/OpenAPI-Specification/blob/main/versions/3.0.4.md#security-scheme-object
 *
 * @package apivalk\apivalk\Documentation\OpenAPI\Object
 */
class SecuritySchemeObject implements ObjectInterface
{
    /** @var string[] */
    private readonly array $audiences;

    /** @param string|string[] $audiences */
    public function __construct(
        private readonly SecuritySchemeTypeEnum $type,
        private readonly string $name,
        private readonly ?string $description,
        private readonly ?string $in,
        private readonly ?string $scheme,
        private readonly ?string $bearerFormat,
        private readonly ?OAuthFlowsObject $flows,
        private readonly ?string $openIdConnectUrl,
        $audiences = [],
        private readonly ?string $parameterName = null
    ) {
        $this->audiences = $this->normalizeAudiences($audiences);
    }

    /** @param string|string[] $audiences */
    public static function http(
        string $name,
        string $scheme,
        ?string $description = null,
        ?string $bearerFormat = null,
        $audiences = []
    ): self {
        return new self(
            SecuritySchemeTypeEnum::Http,
            $name,
            $description,
            null,
            $scheme,
            $bearerFormat,
            null,
            null,
            $audiences
        );
    }

    /**
     * @param string          $name          the key routes refer to in RouteAuthorization
     * @param string          $in            header, query or cookie
     * @param string|string[] $audiences
     * @param string|null     $parameterName the header, query or cookie name the key is sent in, $name when null
     */
    public static function apiKey(
        string $name,
        string $in,
        ?string $description = null,
        $audiences = [],
        ?string $parameterName = null
    ): self {
        return new self(
            SecuritySchemeTypeEnum::ApiKey,
            $name,
            $description,
            $in,
            null,
            null,
            null,
            null,
            $audiences,
            $parameterName
        );
    }

    /** @param string|string[] $audiences */
    public static function oauth2(
        string $name,
        OAuthFlowsObject $flows,
        ?string $description = null,
        $audiences = []
    ): self {
        return new self(
            SecuritySchemeTypeEnum::OAuth2,
            $name,
            $description,
            null,
            null,
            null,
            $flows,
            null,
            $audiences
        );
    }

    /** @param string|string[] $audiences */
    public static function openIdConnect(
        string $name,
        string $openIdConnectUrl,
        ?string $description = null,
        $audiences = []
    ): self {
        return new self(
            SecuritySchemeTypeEnum::OpenIdConnect,
            $name,
            $description,
            null,
            null,
            null,
            null,
            $openIdConnectUrl,
            $audiences
        );
    }

    public function getType(): SecuritySchemeTypeEnum
    {
        return $this->type;
    }

    /**
     * Keys the securitySchemes map, matches RouteAuthorization at runtime and resolves the scheme
     * in the SecuritySchemeCollection — not emitted in toArray().
     */
    public function getName(): string
    {
        return $this->name;
    }

    /** The header, query or cookie name an API key is sent in. */
    public function getParameterName(): string
    {
        return $this->parameterName ?? $this->name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getIn(): ?string
    {
        return $this->in;
    }

    public function getScheme(): ?string
    {
        return $this->scheme;
    }

    public function getBearerFormat(): ?string
    {
        return $this->bearerFormat;
    }

    public function getFlows(): ?OAuthFlowsObject
    {
        return $this->flows;
    }

    public function getOpenIdConnectUrl(): ?string
    {
        return $this->openIdConnectUrl;
    }

    /** @return string[] */
    public function getAudiences(): array
    {
        return $this->audiences;
    }

    #[\Override]
    public function toArray(): array
    {
        $base = array_filter(
            [
                'type' => $this->type->value,
                'description' => $this->description,
                'x-audience' => $this->audiences,
            ]
        );

        return match ($this->type) {
            SecuritySchemeTypeEnum::ApiKey => array_filter(
                $base + [
                    'name' => $this->getParameterName(),
                    'in' => $this->in,
                ]
            ),
            SecuritySchemeTypeEnum::Http => array_filter(
                $base + [
                    'scheme' => $this->scheme,
                    'bearerFormat' => $this->bearerFormat,
                ]
            ),
            SecuritySchemeTypeEnum::OAuth2 => array_filter(
                $base + [
                    'flows' => $this->flows instanceof OAuthFlowsObject ? array_filter($this->flows->toArray()) : null,
                ]
            ),
            SecuritySchemeTypeEnum::OpenIdConnect => array_filter(
                $base + [
                    'openIdConnectUrl' => $this->openIdConnectUrl,
                ]
            ),
            SecuritySchemeTypeEnum::MutualTls => $base,
        };
    }

    /**
     * @param string|string[] $audiences
     *
     * @return string[]
     */
    private function normalizeAudiences($audiences): array
    {
        if (\is_string($audiences)) {
            return [$audiences];
        }

        return \array_values($audiences);
    }
}
