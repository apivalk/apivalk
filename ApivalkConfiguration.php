<?php

declare(strict_types=1);

namespace apivalk\apivalk;

use apivalk\apivalk\Documentation\OpenAPI\Object\SecuritySchemeObject;
use apivalk\apivalk\Http\Controller\ApivalkControllerFactory;
use apivalk\apivalk\Http\Controller\ApivalkControllerFactoryInterface;
use apivalk\apivalk\Http\i18n\Locale;
use apivalk\apivalk\Http\i18n\LocalizationConfiguration;
use apivalk\apivalk\Http\Response\AbstractApivalkResponse;
use apivalk\apivalk\Middleware\MiddlewareStack;
use apivalk\apivalk\Router\AbstractRouter;
use apivalk\apivalk\Security\SecuritySchemeCollection;
use apivalk\apivalk\Util\IpResolver;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class ApivalkConfiguration
{
    private readonly MiddlewareStack $middlewareStack;
    private readonly MiddlewareStack $globalMiddlewareStack;
    /** @var callable(\Throwable, ServerRequestInterface): AbstractApivalkResponse */
    private $exceptionHandler;
    private ResponseFactoryInterface $responseFactory;
    private StreamFactoryInterface $streamFactory;
    /** @var list<string> */
    private array $trustedProxies = [];
    private readonly LoggerInterface $logger;
    private LocalizationConfiguration $localizationConfiguration;
    private ?ApivalkControllerFactoryInterface $controllerFactory = null;
    private ?string $traceIdResponseHeaderName = null;
    private ?\DateTimeZone $dateTimeTimezone = null;
    private readonly SecuritySchemeCollection $securitySchemes;

    /**
     * @param (callable(\Throwable, ServerRequestInterface): AbstractApivalkResponse)|null $exceptionHandler turns a
     *        failure into a response, ApivalkExceptionHandler::handle() by default. It also receives the request
     *        being handled; a handler that takes only the throwable works as well.
     */
    public function __construct(
        private readonly AbstractRouter $router,
        ?callable $exceptionHandler = null,
        private readonly ?ContainerInterface $container = null,
        ?LoggerInterface $logger = null,
        ?LocalizationConfiguration $localizationConfiguration = null
    ) {
        $this->middlewareStack = new MiddlewareStack();
        $this->globalMiddlewareStack = new MiddlewareStack();
        $this->exceptionHandler = $exceptionHandler ?? ApivalkExceptionHandler::handle(...);
        $this->responseFactory = new Psr17Factory();
        $this->streamFactory = $this->responseFactory;
        $this->logger = $logger ?? new NullLogger();
        $this->securitySchemes = new SecuritySchemeCollection();

        if (!$localizationConfiguration instanceof LocalizationConfiguration) {
            $this->localizationConfiguration = new LocalizationConfiguration(Locale::en());
        } else {
            $this->localizationConfiguration = $localizationConfiguration;
        }
    }

    /**
     * Middleware that runs once the request is routed, around the controller: authentication, security,
     * rate limiting, validation and your own. ApivalkContext::fromRequest($request) works here.
     */
    public function getMiddlewareStack(): MiddlewareStack
    {
        return $this->middlewareStack;
    }

    /**
     * Middleware that runs before routing, for every request including those that end in a 404 or 405,
     * e.g. CORS or a request id. There is no ApivalkContext yet.
     */
    public function getGlobalMiddlewareStack(): MiddlewareStack
    {
        return $this->globalMiddlewareStack;
    }

    public function getRouter(): AbstractRouter
    {
        return $this->router;
    }

    /** Sends the ApivalkTraceId of every request back to the client in this header, so support can quote it. */
    public function enableTraceIdInResponseHeaders(string $headerName = 'X-Apivalk-Trace-Id'): void
    {
        $this->traceIdResponseHeaderName = $headerName;
    }

    /** Null while the trace id stays out of the response, the default. */
    public function getTraceIdResponseHeaderName(): ?string
    {
        return $this->traceIdResponseHeaderName;
    }

    /** Replaces the default factory, which builds controllers through the container, or with new. */
    public function setControllerFactory(ApivalkControllerFactoryInterface $controllerFactory): void
    {
        $this->controllerFactory = $controllerFactory;
    }

    public function getControllerFactory(): ApivalkControllerFactoryInterface
    {
        return $this->controllerFactory ??= new ApivalkControllerFactory($this->container);
    }

    /** @return callable(\Throwable, ServerRequestInterface): AbstractApivalkResponse */
    public function getExceptionHandler(): callable
    {
        return $this->exceptionHandler;
    }

    /** Replaces the nyholm/psr7 default, for a host that ships another PSR-7 implementation. */
    public function setResponseFactory(ResponseFactoryInterface $responseFactory): void
    {
        $this->responseFactory = $responseFactory;
    }

    public function getResponseFactory(): ResponseFactoryInterface
    {
        return $this->responseFactory;
    }

    /** Replaces the nyholm/psr7 default, for a host that ships another PSR-7 implementation. */
    public function setStreamFactory(StreamFactoryInterface $streamFactory): void
    {
        $this->streamFactory = $streamFactory;
    }

    public function getStreamFactory(): StreamFactoryInterface
    {
        return $this->streamFactory;
    }

    /**
     * The proxies (addresses or CIDR ranges) in front of the application. Only they may name the client in
     * X-Forwarded-For; without any, forwarding headers are read as in apivalk 3. See IpResolver.
     *
     * @param list<string> $trustedProxies
     *
     * @throws \InvalidArgumentException for an entry that is neither an address nor a CIDR range
     */
    public function setTrustedProxies(array $trustedProxies): void
    {
        // Fails at configuration time instead of on the first request.
        new IpResolver($trustedProxies);

        $this->trustedProxies = $trustedProxies;
    }

    /** @return list<string> */
    public function getTrustedProxies(): array
    {
        return $this->trustedProxies;
    }

    /**
     * Converts every DateTimeProperty value of a request (query, body, filters) to this timezone, so
     * 2026-11-01T10:00:00Z and 2026-11-01T11:00:00+01:00 reach the controller as the same value. Without it a
     * value keeps the offset the client sent. Parameter::getRawValue() and a filter's raw() keep the original.
     */
    public function setDateTimeTimezone(\DateTimeZone $dateTimeTimezone): void
    {
        $this->dateTimeTimezone = $dateTimeTimezone;
    }

    public function getDateTimeTimezone(): ?\DateTimeZone
    {
        return $this->dateTimeTimezone;
    }

    public function getContainer(): ?ContainerInterface
    {
        return $this->container;
    }

    public function getLogger(): LoggerInterface
    {
        return $this->logger;
    }

    public function getLocalizationConfiguration(): LocalizationConfiguration
    {
        return $this->localizationConfiguration;
    }

    public function addSecurityScheme(SecuritySchemeObject $securityScheme): void
    {
        $this->securitySchemes->add($securityScheme);
    }

    public function getSecuritySchemes(): SecuritySchemeCollection
    {
        return $this->securitySchemes;
    }
}
