<?php

declare(strict_types=1);

namespace apivalk\apivalk\Router\RateLimit;

use apivalk\apivalk\Http\Request\ApivalkRequestInterface;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Security\AuthIdentity\AbstractAuthIdentity;

class RateLimitContext
{
    public function __construct(
        private readonly ?string $ip,
        private readonly AbstractAuthIdentity $authIdentity,
        private readonly string $route,
        private readonly string $method
    ) {
    }

    public static function byRequest(Route $route, ApivalkRequestInterface $abstractApivalkRequest): self
    {
        return new self(
            $abstractApivalkRequest->getIp(),
            $abstractApivalkRequest->getAuthIdentity(),
            $route->getUrl(),
            $abstractApivalkRequest->getMethod()->value
        );
    }

    public function getIp(): ?string
    {
        return $this->ip;
    }

    public function getAuthIdentity(): AbstractAuthIdentity
    {
        return $this->authIdentity;
    }

    public function getRoute(): string
    {
        return $this->route;
    }

    public function getMethod(): string
    {
        return $this->method;
    }
}
