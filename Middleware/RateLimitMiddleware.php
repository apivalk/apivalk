<?php

declare(strict_types=1);

namespace apivalk\apivalk\Middleware;

use apivalk\apivalk\Http\ApivalkContext;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use apivalk\apivalk\Cache\CacheInterface;
use apivalk\apivalk\Http\Response\TooManyRequestsApivalkResponse;
use apivalk\apivalk\Router\RateLimit\RateLimitContext;
use apivalk\apivalk\Router\RateLimit\RateLimiter;
use apivalk\apivalk\Router\RateLimit\RateLimitInterface;

final readonly class RateLimitMiddleware implements MiddlewareInterface
{
    public function __construct(private CacheInterface $cache)
    {
    }

    #[\Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $context = ApivalkContext::fromRequest($request);
        $route = $context->getRoute();
        $rateLimit = $route->getRateLimit();

        if (!$rateLimit instanceof RateLimitInterface) {
            return $handler->handle($request);
        }

        $rateLimitContext = RateLimitContext::byRequest($route, $context->getRequest());
        $rateLimiter = new RateLimiter($this->cache);

        $rateLimitResult = $rateLimiter->allow($rateLimit, $rateLimitContext);
        $context->getRequest()->setRateLimitResult($rateLimitResult);

        if ($rateLimitResult->isExceeded()) {
            return $context->respond(new TooManyRequestsApivalkResponse());
        }

        return $handler->handle($request);
    }
}
