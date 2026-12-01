<?php

declare(strict_types=1);

namespace apivalk\apivalk\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * PSR-15 middleware, run in the order they were added: the first one added sees the request first and the
 * response last.
 */
class MiddlewareStack
{
    /** @var list<MiddlewareInterface> */
    private array $middlewares = [];

    public function add(MiddlewareInterface $middleware): void
    {
        $this->middlewares[] = $middleware;
    }

    /** Runs the request through every middleware and then through $finalHandler. */
    public function handle(ServerRequestInterface $request, RequestHandlerInterface $finalHandler): ResponseInterface
    {
        return new MiddlewareChain($this->middlewares, $finalHandler)->handle($request);
    }
}
