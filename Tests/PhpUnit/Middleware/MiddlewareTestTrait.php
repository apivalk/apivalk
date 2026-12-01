<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Middleware;

use apivalk\apivalk\Http\ApivalkContext;
use apivalk\apivalk\Http\Controller\AbstractApivalkController;
use apivalk\apivalk\Http\Request\ApivalkRequestInterface;
use apivalk\apivalk\Http\Response\Responder;
use apivalk\apivalk\Router\Route\Route;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

trait MiddlewareTestTrait
{
    /** Status the rest of the stack answers with, so a test sees whether the middleware handed the request on. */
    private const int HANDED_ON = 204;

    /**
     * Runs $middleware the way the middleware stack does: the request carries the ApivalkContext of $route
     * and $typedRequest, and the rest of the stack answers HANDED_ON.
     */
    private function runMiddleware(
        MiddlewareInterface $middleware,
        ApivalkRequestInterface $typedRequest,
        Route $route,
        ?ServerRequestInterface $serverRequest = null
    ): ResponseInterface {
        $factory = new Psr17Factory();
        $context = new ApivalkContext(
            $route,
            AbstractApivalkController::class,
            $typedRequest,
            new Responder($factory, $factory)
        );

        return $middleware->process(
            $context->attachTo($serverRequest ?? new ServerRequest('GET', '/')),
            new class implements RequestHandlerInterface {
                public function handle(ServerRequestInterface $request): ResponseInterface
                {
                    return new Response(204);
                }
            }
        );
    }

    /** @return array<array-key, mixed> */
    private function jsonOf(ResponseInterface $response): array
    {
        $decoded = json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }
}
