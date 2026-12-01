<?php

declare(strict_types=1);

namespace apivalk\apivalk\Middleware;

use apivalk\apivalk\Http\ApivalkContext;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use apivalk\apivalk\Security\RouteAuthorization;
use apivalk\apivalk\Documentation\OpenAPI\Object\SecuritySchemeTypeEnum;
use apivalk\apivalk\Http\Response\ForbiddenApivalkResponse;
use apivalk\apivalk\Http\Response\UnauthorizedApivalkResponse;
use apivalk\apivalk\Security\SecuritySchemeCollection;

final readonly class SecurityMiddleware implements MiddlewareInterface
{
    public function __construct(private SecuritySchemeCollection $securitySchemes)
    {
    }

    #[\Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $context = ApivalkContext::fromRequest($request);
        $routeAuthorization = $context->getRoute()->getRouteAuthorization();

        if (!$routeAuthorization instanceof RouteAuthorization) {
            return $handler->handle($request);
        }

        $authIdentity = $context->getRequest()->getAuthIdentity();

        $audiences = $this->securitySchemes->get($routeAuthorization->getSecuritySchemeName())->getAudiences();

        // A token issued for another audience is not valid for this API at all (RFC 6750
        // invalid_token), so it is rejected before scopes turn a foreign token into a 403.
        if ($audiences !== [] && !$authIdentity->isAnyAudGranted($audiences)) {
            return $this->unauthorized($request, $routeAuthorization);
        }

        foreach ($routeAuthorization->getRequiredScopes() as $requiredScope) {
            if (!$authIdentity->isScopeGranted($requiredScope)) {
                if ($authIdentity->isAuthenticated()) {
                    return $context->respond(new ForbiddenApivalkResponse());
                }

                return $this->unauthorized($request, $routeAuthorization);
            }
        }

        foreach ($routeAuthorization->getRequiredPermissions() as $requiredPermission) {
            if (!$authIdentity->isPermissionGranted($requiredPermission)) {
                if ($authIdentity->isAuthenticated()) {
                    return $context->respond(new ForbiddenApivalkResponse());
                }

                return $this->unauthorized($request, $routeAuthorization);
            }
        }

        if (!$authIdentity->isAuthenticated()) {
            return $this->unauthorized($request, $routeAuthorization);
        }

        return $handler->handle($request);
    }

    /**
     * RFC 9110 section 11.6.1 requires a challenge on every 401. For bearer tokens, RFC 6750 section 3.1 adds
     * invalid_token when a token was presented but not accepted; a request without one, or with credentials of
     * another scheme such as Basic, gets the bare challenge.
     */
    private function unauthorized(ServerRequestInterface $request, RouteAuthorization $routeAuthorization): ResponseInterface
    {
        $context = ApivalkContext::fromRequest($request);
        $scheme = $this->securitySchemes->get($routeAuthorization->getSecuritySchemeName());

        $challenge = match ($scheme->getType()) {
            SecuritySchemeTypeEnum::Http => ucfirst(strtolower($scheme->getScheme() ?? 'bearer')),
            SecuritySchemeTypeEnum::OAuth2, SecuritySchemeTypeEnum::OpenIdConnect => 'Bearer',
            // HTTP defines no challenge for API keys or client certificates; the scheme type names them.
            SecuritySchemeTypeEnum::ApiKey => 'ApiKey',
            SecuritySchemeTypeEnum::MutualTls => 'MutualTLS',
        };

        $bearerTokenPresented = $context->getRequest()->getAuthIdentity()->isAuthenticated()
            || preg_match('/^Bearer\s/i', $request->getHeaderLine('Authorization')) === 1;
        if ($challenge === 'Bearer' && $bearerTokenPresented) {
            $challenge .= ' error="invalid_token"';
        }

        $response = new UnauthorizedApivalkResponse();
        $response->addHeaders(['WWW-Authenticate' => $challenge]);

        return $context->respond($response);
    }
}
