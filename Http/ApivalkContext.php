<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http;

use apivalk\apivalk\Http\Controller\AbstractApivalkController;
use apivalk\apivalk\Http\Request\ApivalkRequestInterface;
use apivalk\apivalk\Http\Response\AbstractApivalkResponse;
use apivalk\apivalk\Http\Response\Responder;
use apivalk\apivalk\Router\Route\Route;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * What apivalk knows about the current request once it is routed: the route, the controller and the typed
 * request. Middleware in Apivalk's middleware stack reads it with ApivalkContext::fromRequest($request) and turns a
 * typed response such as UnauthorizedApivalkResponse into the PSR-7 response it returns with respond().
 */
final readonly class ApivalkContext
{
    private const string ATTRIBUTE = 'apivalk.context';

    /**
     * @param class-string<AbstractApivalkController> $controllerClass
     */
    public function __construct(
        private Route $route,
        private string $controllerClass,
        private ApivalkRequestInterface $request,
        private Responder $responder
    ) {
    }

    /**
     * @throws \LogicException when the request was not routed by apivalk, e.g. in the global middleware stack
     */
    public static function fromRequest(ServerRequestInterface $serverRequest): self
    {
        $context = $serverRequest->getAttribute(self::ATTRIBUTE);

        if (!$context instanceof self) {
            throw new \LogicException(
                'No apivalk context on this request: ApivalkContext::fromRequest() works in middleware added to '
                . 'ApivalkConfiguration::getMiddlewareStack(), which runs after routing, not in the global stack'
            );
        }

        return $context;
    }

    #[\NoDiscard]
    public function attachTo(ServerRequestInterface $serverRequest): ServerRequestInterface
    {
        return $serverRequest->withAttribute(self::ATTRIBUTE, $this);
    }

    /** The route as the controller's getRoute() declares it. */
    public function getRoute(): Route
    {
        return $this->route;
    }

    /** @return class-string<AbstractApivalkController> */
    public function getControllerClass(): string
    {
        return $this->controllerClass;
    }

    public function getRequest(): ApivalkRequestInterface
    {
        return $this->request;
    }

    public function getApivalkTraceId(): string
    {
        return $this->request->getApivalkTraceId();
    }

    #[\NoDiscard]
    public function respond(AbstractApivalkResponse $response): ResponseInterface
    {
        return $this->responder->respond($response);
    }
}
