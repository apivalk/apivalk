<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Handler;

use apivalk\apivalk\Documentation\Request\RequestDocumentationFactory;
use apivalk\apivalk\Http\ApivalkContext;
use apivalk\apivalk\Http\ApivalkTraceId;
use apivalk\apivalk\Http\Controller\ApivalkControllerFactoryInterface;
use apivalk\apivalk\Http\i18n\Locale;
use apivalk\apivalk\Http\i18n\LocaleResolver;
use apivalk\apivalk\Http\i18n\LocalizationConfiguration;
use apivalk\apivalk\Http\Request\ApivalkRequestInterface;
use apivalk\apivalk\Http\Request\Population\RequestPopulationContext;
use apivalk\apivalk\Http\Request\RequestClassResolver;
use apivalk\apivalk\Http\Response\Responder;
use apivalk\apivalk\Middleware\MiddlewareStack;
use apivalk\apivalk\Router\AbstractRouter;
use apivalk\apivalk\Router\RateLimit\RateLimitResult;
use apivalk\apivalk\Router\RouteMatch;
use apivalk\apivalk\Util\IpResolver;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Routes the request, builds the typed request the middleware and the controller work with, and runs the
 * middleware stack around the controller.
 *
 * @internal
 */
final readonly class RoutingHandler implements RequestHandlerInterface
{
    private DispatchHandler $dispatchHandler;

    /**
     * @param \Closure(\Throwable, ServerRequestInterface): ResponseInterface $failureResponder logs a throwable
     *        and turns it into the exception handler's response
     */
    public function __construct(
        private AbstractRouter $router,
        private MiddlewareStack $middlewareStack,
        private Responder $responder,
        private LocalizationConfiguration $localizationConfiguration,
        private IpResolver $ipResolver,
        ApivalkControllerFactoryInterface $controllerFactory,
        private \Closure $failureResponder,
        private ?\DateTimeZone $dateTimeTimezone = null,
    ) {
        $this->dispatchHandler = new DispatchHandler($controllerFactory);
    }

    #[\Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $locale = LocaleResolver::resolve($this->localizationConfiguration, $request);
        $typedRequest = null;

        // Failures are answered here, inside the global middleware stack, so its middleware (CORS, request id)
        // see the 500 like any other response.
        try {
            $routeMatch = $this->router->match($request);

            if ($routeMatch instanceof RouteMatch) {
                $controllerClass = $routeMatch->controllerClass;
                $typedRequest = $this->buildRequest($routeMatch, $request, $locale);
                $context = new ApivalkContext(
                    $controllerClass::getRoute(),
                    $controllerClass,
                    $typedRequest,
                    $this->responder
                );

                $response = $this->middlewareStack->handle($context->attachTo($request), $this->dispatchHandler);
            } else {
                $response = $this->responder->respond($routeMatch);
            }
        } catch (\Throwable $throwable) {
            $response = ($this->failureResponder)($throwable, $request);
        }

        // RateLimitMiddleware records the result on the request; every response it saw carries the headers.
        $rateLimitResult = $typedRequest?->getRateLimitResult();
        if ($rateLimitResult instanceof RateLimitResult) {
            foreach ($rateLimitResult->toHeaderArray() as $name => $value) {
                $response = $response->withHeader($name, (string)$value);
            }
        }

        return $response->withHeader('Content-Language', $locale->getTag());
    }

    private function buildRequest(
        RouteMatch $routeMatch,
        ServerRequestInterface $serverRequest,
        Locale $locale
    ): ApivalkRequestInterface
    {
        $requestClass = RequestClassResolver::resolve($routeMatch->controllerClass);
        $documentation = RequestDocumentationFactory::buildRuntimeDocumentation(
            $routeMatch->route,
            $routeMatch->controllerClass
        );

        $request = new $requestClass();
        $request->setLocale($locale);
        // Apivalk::handle() sets it; a caller that drives the handler directly still gets a valid id.
        $request->setApivalkTraceId(ApivalkTraceId::fromRequest($serverRequest) ?? ApivalkTraceId::generate());
        $request->setIp($this->ipResolver->resolve($serverRequest));

        // An attribute, because populate() is part of ApivalkRequestInterface and stays as it is.
        if ($this->dateTimeTimezone instanceof \DateTimeZone) {
            $serverRequest = $serverRequest->withAttribute(
                RequestPopulationContext::DATE_TIME_TIMEZONE_ATTRIBUTE,
                $this->dateTimeTimezone,
            );
        }

        $request->populate($routeMatch->route, $documentation, $serverRequest);

        return $request;
    }
}
