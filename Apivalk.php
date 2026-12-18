<?php

declare(strict_types=1);

namespace apivalk\apivalk;

use apivalk\apivalk\Http\ApivalkTraceId;
use apivalk\apivalk\Http\Emitter\SapiEmitter;
use apivalk\apivalk\Http\Handler\RoutingHandler;
use apivalk\apivalk\Http\i18n\LocaleResolver;
use apivalk\apivalk\Http\i18n\LocalizationConfiguration;
use apivalk\apivalk\Http\Request\GlobalServerRequestFactory;
use apivalk\apivalk\Http\Response\AbstractApivalkResponse;
use apivalk\apivalk\Http\Response\BadRequestApivalkResponse;
use apivalk\apivalk\Http\Response\Responder;
use apivalk\apivalk\Middleware\MiddlewareStack;
use apivalk\apivalk\Router\AbstractRouter;
use apivalk\apivalk\Security\SecuritySchemeCollection;
use apivalk\apivalk\Util\IpResolver;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;

/**
 * The application as a PSR-15 request handler. A host, a runtime or a test passes a request to handle();
 * a plain PHP front controller or a FrankenPHP worker calls run(), which reads the request from PHP's globals
 * and sends the response.
 */
class Apivalk implements RequestHandlerInterface
{
    private readonly Responder $responder;
    private readonly RoutingHandler $routingHandler;

    public function __construct(private readonly ApivalkConfiguration $configuration)
    {
        $this->responder = new Responder(
            $this->configuration->getResponseFactory(),
            $this->configuration->getStreamFactory()
        );

        $this->routingHandler = new RoutingHandler(
            $this->configuration->getRouter(),
            $this->configuration->getMiddlewareStack(),
            $this->responder,
            $this->configuration->getLocalizationConfiguration(),
            new IpResolver($this->configuration->getTrustedProxies()),
            $this->configuration->getControllerFactory(),
            $this->respondToThrowable(...),
            $this->configuration->getDateTimeTimezone(),
        );

        $this->configuration->getSecuritySchemes()->assertRoutesResolvable($this->configuration->getRouter());
    }

    public function run(): void
    {
        try {
            $request = GlobalServerRequestFactory::create();
        } catch (\InvalidArgumentException $invalidArgumentException) {
            // nyholm rejects a request it cannot represent, e.g. a Host port above 65535. That is the client's
            // fault, so it gets a 400 instead of ending the process.
            $traceId = ApivalkTraceId::generate();
            $this->configuration->getLogger()->warning(
                \sprintf('Malformed request rejected: %s', $invalidArgumentException->getMessage()),
                ['exception' => $invalidArgumentException, ApivalkTraceId::LOG_CONTEXT_KEY => $traceId]
            );
            $defaultLocale = $this->configuration->getLocalizationConfiguration()->getDefaultLocale();
            $response = $this->responder->respond(new BadRequestApivalkResponse())
                ->withHeader('Content-Language', $defaultLocale->getTag());
            new SapiEmitter()->emit($this->withTraceIdHeader($response, $traceId));

            return;
        }

        new SapiEmitter()->emit($this->handle($request));
    }

    /**
     * Never throws for a failure inside the application: it is logged and turned into a response by the
     * configured exception handler, a 500 by default. A failure behind the global middleware stack is answered
     * inside it, so global middleware see the 500 too.
     */
    #[\Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $traceId = ApivalkTraceId::fromRequest($request) ?? ApivalkTraceId::generate();
        $request = $request->withAttribute(ApivalkTraceId::ATTRIBUTE, $traceId);

        try {
            $response = $this->configuration->getGlobalMiddlewareStack()->handle($request, $this->routingHandler);
        } catch (\Throwable $throwable) {
            // Only a failing global middleware gets here; the RoutingHandler answers everything behind it.
            $response = $this->respondToThrowable($throwable, $request);
        }

        // The RoutingHandler names the language of every response it produced. A global middleware that
        // answered or failed before routing leaves it to this fallback.
        if (!$response->hasHeader('Content-Language')) {
            $locale = LocaleResolver::resolve($this->configuration->getLocalizationConfiguration(), $request);
            $response = $response->withHeader('Content-Language', $locale->getTag());
        }

        return $this->withTraceIdHeader($response, $traceId);
    }

    public function getMiddlewareStack(): MiddlewareStack
    {
        return $this->configuration->getMiddlewareStack();
    }

    public function getGlobalMiddlewareStack(): MiddlewareStack
    {
        return $this->configuration->getGlobalMiddlewareStack();
    }

    public function getRouter(): AbstractRouter
    {
        return $this->configuration->getRouter();
    }

    public function getResponder(): Responder
    {
        return $this->responder;
    }

    public function getContainer(): ?ContainerInterface
    {
        return $this->configuration->getContainer();
    }

    public function getLogger(): LoggerInterface
    {
        return $this->configuration->getLogger();
    }

    public function getLocalizationConfiguration(): LocalizationConfiguration
    {
        return $this->configuration->getLocalizationConfiguration();
    }

    public function getSecuritySchemes(): SecuritySchemeCollection
    {
        return $this->configuration->getSecuritySchemes();
    }

    private function withTraceIdHeader(ResponseInterface $response, string $traceId): ResponseInterface
    {
        $headerName = $this->configuration->getTraceIdResponseHeaderName();

        return $headerName === null ? $response : $response->withHeader($headerName, $traceId);
    }

    private function respondToThrowable(\Throwable $throwable, ServerRequestInterface $request): ResponseInterface
    {
        $logger = $this->configuration->getLogger();
        $traceId = ApivalkTraceId::fromRequest($request);
        $logger->error(
            \sprintf('Unhandled %s while handling a request: %s', $throwable::class, $throwable->getMessage()),
            ['exception' => $throwable, ApivalkTraceId::LOG_CONTEXT_KEY => $traceId]
        );

        try {
            return $this->responder->respond($this->callExceptionHandler($throwable, $request));
        } catch (\Throwable $handlerFailure) {
            // A handler that throws, returns no response or returns one the Responder cannot render (NAN in the
            // body, a line break in a header) must not turn one failure into an escaping second one.
            $logger->critical(
                \sprintf(
                    'The configured exception handler failed with %s: %s',
                    $handlerFailure::class,
                    $handlerFailure->getMessage()
                ),
                ['exception' => $handlerFailure, ApivalkTraceId::LOG_CONTEXT_KEY => $traceId]
            );

            return $this->responder->respond(ApivalkExceptionHandler::handle($throwable, $request));
        }
    }

    /** The return type turns a handler that returns anything but a response into a TypeError right here. */
    private function callExceptionHandler(
        \Throwable $throwable,
        ServerRequestInterface $request
    ): AbstractApivalkResponse {
        return ($this->configuration->getExceptionHandler())($throwable, $request);
    }
}
