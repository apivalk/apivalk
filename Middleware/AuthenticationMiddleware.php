<?php

declare(strict_types=1);

namespace apivalk\apivalk\Middleware;

use apivalk\apivalk\Http\ApivalkContext;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use apivalk\apivalk\Security\AuthIdentity\AbstractAuthIdentity;
use apivalk\apivalk\Security\Authenticator\AuthenticatorInterface;

final readonly class AuthenticationMiddleware implements MiddlewareInterface
{
    public function __construct(private AuthenticatorInterface $authenticator)
    {
    }

    #[\Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // Read first, so a middleware placed in the global stack fails on every request, not only on
        // authenticated ones.
        $typedRequest = ApivalkContext::fromRequest($request)->getRequest();

        if (preg_match('/^Bearer\s+(\S+)$/i', $request->getHeaderLine('Authorization'), $matches) === 1) {
            $identity = $this->authenticator->authenticate($matches[1]);

            if ($identity instanceof AbstractAuthIdentity) {
                $typedRequest->setAuthIdentity($identity);
            }
        }

        return $handler->handle($request);
    }
}
