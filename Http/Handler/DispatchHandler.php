<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Handler;

use apivalk\apivalk\Http\ApivalkContext;
use apivalk\apivalk\Http\Controller\ApivalkControllerFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * The innermost handler: builds the controller and invokes it with the typed request.
 *
 * @internal
 */
final readonly class DispatchHandler implements RequestHandlerInterface
{
    public function __construct(private ApivalkControllerFactoryInterface $controllerFactory)
    {
    }

    #[\Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $context = ApivalkContext::fromRequest($request);
        $controller = $this->controllerFactory->create($context->getControllerClass());

        // The typed request was built before the routed middleware ran; hand on what they made of the request.
        $typedRequest = $context->getRequest();
        $typedRequest->setServerRequest($request);

        return $context->respond($controller->__invoke($typedRequest));
    }
}
