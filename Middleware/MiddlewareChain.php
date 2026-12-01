<?php

declare(strict_types=1);

namespace apivalk\apivalk\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * The handler each middleware of a MiddlewareStack receives: it runs the next middleware, or the final
 * handler once all of them have run.
 *
 * @internal
 */
final readonly class MiddlewareChain implements RequestHandlerInterface
{
    /**
     * @param list<MiddlewareInterface> $middlewares
     */
    public function __construct(
        private array $middlewares,
        private RequestHandlerInterface $finalHandler,
        private int $position = 0
    ) {
    }

    #[\Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $middleware = $this->middlewares[$this->position] ?? null;

        if (!$middleware instanceof MiddlewareInterface) {
            return $this->finalHandler->handle($request);
        }

        return $middleware->process($request, new self($this->middlewares, $this->finalHandler, $this->position + 1));
    }
}
