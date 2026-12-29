<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit;

use apivalk\apivalk\Apivalk;
use apivalk\apivalk\ApivalkConfiguration;
use apivalk\apivalk\Http\ApivalkContext;
use apivalk\apivalk\Http\ApivalkTraceId;
use apivalk\apivalk\Http\i18n\Locale;
use apivalk\apivalk\Http\i18n\LocalizationConfiguration;
use apivalk\apivalk\Http\Response\AbstractApivalkResponse;
use apivalk\apivalk\Http\Response\BadRequestApivalkResponse;
use apivalk\apivalk\Http\Response\InternalServerErrorApivalkResponse;
use apivalk\apivalk\Http\Response\NotFoundApivalkResponse;
use apivalk\apivalk\Http\Response\Responder;
use apivalk\apivalk\Router\AbstractRouter;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use apivalk\apivalk\Http\Controller\AbstractApivalkController;
use apivalk\apivalk\Http\Controller\ApivalkControllerFactoryInterface;
use apivalk\apivalk\Http\Request\Resource\ResourceRequest;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Router\RouteMatch;
use apivalk\apivalk\Router\RateLimit\RateLimitResult;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;

final class ApivalkTest extends TestCase
{
    private const string UUID_V7 = '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

    public function testGetters(): void
    {
        $router = $this->createStub(AbstractRouter::class);
        $container = $this->createStub(ContainerInterface::class);
        $logger = $this->createStub(LoggerInterface::class);
        $localizationConfiguration = new LocalizationConfiguration(Locale::en());

        $config = new ApivalkConfiguration($router, null, $container, $logger, $localizationConfiguration);
        $apivalk = new Apivalk($config);

        $this->assertSame($config->getMiddlewareStack(), $apivalk->getMiddlewareStack());
        $this->assertSame($config->getGlobalMiddlewareStack(), $apivalk->getGlobalMiddlewareStack());
        $this->assertInstanceOf(Responder::class, $apivalk->getResponder());
        $this->assertSame($router, $apivalk->getRouter());
        $this->assertSame($container, $apivalk->getContainer());
        $this->assertSame($logger, $apivalk->getLogger());
        $this->assertSame($localizationConfiguration, $apivalk->getLocalizationConfiguration());
    }

    public function testHandleTurnsTheDispatchedResponseIntoAPsr7Response(): void
    {
        $request = new ServerRequest('GET', '/missing');
        $router = $this->createMock(AbstractRouter::class);
        $config = new ApivalkConfiguration($router);
        $router->expects($this->once())
            ->method('match')
            ->with($this->callback(
                static fn(ServerRequestInterface $routed): bool => $routed->getUri() === $request->getUri()
            ))
            ->willReturn(new NotFoundApivalkResponse());

        $response = new Apivalk($config)->handle($request);

        $this->assertSame(404, $response->getStatusCode());
        $this->assertSame('application/json', $response->getHeaderLine('Content-Type'));
        $this->assertSame('en', $response->getHeaderLine('Content-Language'));
        $this->assertSame('{"error":{"key":"not_found","message":"Not found"}}', (string)$response->getBody());
    }

    public function testHandleNamesTheLanguageResolvedFromAcceptLanguage(): void
    {
        $router = $this->createStub(AbstractRouter::class);
        $router->method('match')->willReturn(new NotFoundApivalkResponse());
        $localizationConfiguration = new LocalizationConfiguration(Locale::en());
        $localizationConfiguration->addSupportedLocale(Locale::de());

        $response = new Apivalk(new ApivalkConfiguration($router, null, null, null, $localizationConfiguration))
            ->handle(new ServerRequest('GET', '/', ['Accept-Language' => 'de-DE,de;q=0.9']));

        $this->assertSame('de', $response->getHeaderLine('Content-Language'));
    }

    public function testHandleLogsAThrowableAndAnswersWithA500(): void
    {
        $failure = new \RuntimeException('database is gone');
        $router = $this->createStub(AbstractRouter::class);
        $router->method('match')->willThrowException($failure);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('error')
            ->with(
                'Unhandled RuntimeException while handling a request: database is gone',
                $this->callback(static fn(array $context): bool => $context['exception'] === $failure
                    && preg_match(self::UUID_V7, (string)$context['apivalk_trace_id']) === 1)
            );

        $response = new Apivalk(new ApivalkConfiguration($router, null, null, $logger))
            ->handle(new ServerRequest('GET', '/'));

        $this->assertSame(500, $response->getStatusCode());
        $this->assertSame('en', $response->getHeaderLine('Content-Language'));
        $this->assertStringNotContainsString('database is gone', (string)$response->getBody());
    }

    public function testHandleAnswersAThrowableWithTheConfiguredExceptionHandler(): void
    {
        $router = $this->createStub(AbstractRouter::class);
        $router->method('match')->willThrowException(new \DomainException('invalid state'));
        $exceptionHandler = static fn(\Throwable $throwable): AbstractApivalkResponse
            => new BadRequestApivalkResponse()->setErrorMessage($throwable->getMessage());

        $response = new Apivalk(new ApivalkConfiguration($router, $exceptionHandler))
            ->handle(new ServerRequest('GET', '/'));

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame('{"error":{"key":"bad_request","message":"invalid state"}}', (string)$response->getBody());
    }

    public function testTheGlobalMiddlewareStackRunsBeforeRouting(): void
    {
        $router = $this->createMock(AbstractRouter::class);
        $router->expects($this->never())->method('match');
        $config = new ApivalkConfiguration($router);
        $config->getGlobalMiddlewareStack()->add(new class implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                // e.g. a CORS preflight that must not end in a 405
                return new Response(204);
            }
        });

        $response = new Apivalk($config)->handle(new ServerRequest('OPTIONS', '/v1/anything'));

        $this->assertSame(204, $response->getStatusCode());
        $this->assertSame('en', $response->getHeaderLine('Content-Language'));
    }

    public function testAGlobalMiddlewareSeesTheResponseOfARoutedRequest(): void
    {
        $router = $this->createStub(AbstractRouter::class);
        $router->method('match')->willReturn(new NotFoundApivalkResponse());
        $config = new ApivalkConfiguration($router);
        $config->getGlobalMiddlewareStack()->add(new class implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return $handler->handle($request)->withHeader('X-Request-Id', 'abc');
            }
        });

        $response = new Apivalk($config)->handle(new ServerRequest('GET', '/missing'));

        $this->assertSame(404, $response->getStatusCode());
        $this->assertSame('abc', $response->getHeaderLine('X-Request-Id'));
    }

    public function testAGlobalMiddlewareSeesTheResponseOfAFailedRequest(): void
    {
        $router = $this->createStub(AbstractRouter::class);
        $router->method('match')->willThrowException(new \RuntimeException('database is gone'));
        $config = new ApivalkConfiguration($router);
        $config->getGlobalMiddlewareStack()->add(new class implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                // e.g. CORS: without the header the browser hides the 500 behind a CORS error
                return $handler->handle($request)->withHeader('Access-Control-Allow-Origin', '*');
            }
        });

        $response = new Apivalk($config)->handle(new ServerRequest('GET', '/'));

        $this->assertSame(500, $response->getStatusCode());
        $this->assertSame('*', $response->getHeaderLine('Access-Control-Allow-Origin'));
        $this->assertSame('en', $response->getHeaderLine('Content-Language'));
    }

    public function testAFailingGlobalMiddlewareIsAnsweredWithA500(): void
    {
        $router = $this->createMock(AbstractRouter::class);
        $router->expects($this->never())->method('match');
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');
        $config = new ApivalkConfiguration($router, null, null, $logger);
        $config->getGlobalMiddlewareStack()->add(new class implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                throw new \RuntimeException('session store is gone');
            }
        });

        $response = new Apivalk($config)->handle(new ServerRequest('GET', '/'));

        $this->assertSame(500, $response->getStatusCode());
        $this->assertSame('en', $response->getHeaderLine('Content-Language'));
    }

    public function testTheLanguageIsResolvedFromTheRequestAGlobalMiddlewareHandsOn(): void
    {
        $router = $this->createStub(AbstractRouter::class);
        $router->method('match')->willReturn(new NotFoundApivalkResponse());
        $localizationConfiguration = new LocalizationConfiguration(Locale::en());
        $localizationConfiguration->addSupportedLocale(Locale::de());

        $config = new ApivalkConfiguration($router, null, null, null, $localizationConfiguration);
        $config->getGlobalMiddlewareStack()->add(new class implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                // e.g. ?lang=de mapped onto the header the locale is resolved from
                return $handler->handle($request->withHeader('Accept-Language', 'de'));
            }
        });

        $response = new Apivalk($config)->handle(new ServerRequest('GET', '/missing'));

        $this->assertSame('de', $response->getHeaderLine('Content-Language'));
    }

    public function testAFailedRateLimitedRequestStillCarriesTheRateLimitHeaders(): void
    {
        $router = $this->createStub(AbstractRouter::class);
        $router->method('match')->willReturn(new RouteMatch(ThrowingController::getRoute(), ThrowingController::class));
        $config = new ApivalkConfiguration($router);
        $config->getMiddlewareStack()->add(new class implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                ApivalkContext::fromRequest($request)->getRequest()
                    ->setRateLimitResult(new RateLimitResult('api', 60, 59, 60, time() + 60));

                return $handler->handle($request);
            }
        });

        $response = new Apivalk($config)->handle(new ServerRequest('GET', '/explode'));

        $this->assertSame(500, $response->getStatusCode());
        $this->assertSame('59', $response->getHeaderLine('X-RateLimit-Remaining'));
    }

    public function testTheExceptionHandlerReceivesTheRequest(): void
    {
        $router = $this->createStub(AbstractRouter::class);
        $router->method('match')->willThrowException(new \RuntimeException('x'));
        $exceptionHandler = static fn(\Throwable $throwable, ServerRequestInterface $request): AbstractApivalkResponse
            => new BadRequestApivalkResponse()->setErrorMessage($request->getHeaderLine('X-Request-Id'));

        $response = new Apivalk(new ApivalkConfiguration($router, $exceptionHandler))
            ->handle(new ServerRequest('GET', '/', ['X-Request-Id' => 'abc']));

        $this->assertSame('{"error":{"key":"bad_request","message":"abc"}}', (string)$response->getBody());
    }

    /** @return \Iterator<string, array{\Closure}> */
    public static function brokenExceptionHandlers(): \Iterator
    {
        yield 'throws' => [static fn(\Throwable $throwable): AbstractApivalkResponse => throw new \LogicException('handler bug')];
        // a 3.x style handler that echoed the response and returned nothing
        yield 'returns no response' => [static function (\Throwable $throwable): void {
        }];
    }

    public function testAHandlerResponseTheResponderCannotRenderFallsBackToTheDefault500(): void
    {
        $router = $this->createStub(AbstractRouter::class);
        $router->method('match')->willThrowException(new \RuntimeException('database is gone'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('critical');
        $calls = 0;
        $exceptionHandler = static function (\Throwable $throwable) use (&$calls): AbstractApivalkResponse {
            $calls++;
            $response = new InternalServerErrorApivalkResponse();
            $response->setContext(['ratio' => NAN]);

            return $response;
        };

        $response = new Apivalk(new ApivalkConfiguration($router, $exceptionHandler, null, $logger))
            ->handle(new ServerRequest('GET', '/'));

        $this->assertSame(500, $response->getStatusCode());
        $this->assertSame(1, $calls, 'the handler runs once, the global stack sees a 500, not an exception');
    }

    #[DataProvider('brokenExceptionHandlers')]
    public function testABrokenExceptionHandlerFallsBackToTheDefault500(\Closure $exceptionHandler): void
    {
        $router = $this->createStub(AbstractRouter::class);
        $router->method('match')->willThrowException(new \RuntimeException('database is gone'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');
        $logger->expects($this->once())
            ->method('critical')
            ->with($this->stringStartsWith('The configured exception handler failed with '));

        $response = new Apivalk(new ApivalkConfiguration($router, $exceptionHandler, null, $logger))
            ->handle(new ServerRequest('GET', '/'));

        $this->assertSame(500, $response->getStatusCode());
    }

    public function testTheControllerSeesWhatGlobalAndRoutedMiddlewareAddedToTheRequest(): void
    {
        $router = $this->createStub(AbstractRouter::class);
        $router->method('match')->willReturn(new RouteMatch(AttributeEchoController::getRoute(), AttributeEchoController::class));
        $config = new ApivalkConfiguration($router);
        $config->getGlobalMiddlewareStack()->add(new class implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return $handler->handle($request->withAttribute('request_id', 'abc'));
            }
        });
        $config->getMiddlewareStack()->add(new class implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return $handler->handle($request->withAttribute('tenant', 'acme'));
            }
        });

        $response = new Apivalk($config)->handle(new ServerRequest('GET', '/echo'));

        $this->assertSame('{"error":{"key":"bad_request","message":"abc acme"}}', (string)$response->getBody());
    }

    public function testEveryRequestGetsATraceIdThatControllerAndMiddlewareSee(): void
    {
        $router = $this->createStub(AbstractRouter::class);
        $router->method('match')
            ->willReturn(new RouteMatch(TraceIdEchoController::getRoute(), TraceIdEchoController::class));
        $config = new ApivalkConfiguration($router);
        $config->getMiddlewareStack()->add(new class implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return $handler->handle($request)
                    ->withHeader('X-Seen-By-Middleware', ApivalkContext::fromRequest($request)->getApivalkTraceId());
            }
        });

        $response = new Apivalk($config)->handle(new ServerRequest('GET', '/trace'));

        $traceId = $response->getHeaderLine('X-Seen-By-Middleware');
        $this->assertMatchesRegularExpression(self::UUID_V7, $traceId);
        $this->assertSame(\sprintf('{"error":{"key":"bad_request","message":"%s"}}', $traceId), (string)$response->getBody());
        $this->assertFalse($response->hasHeader('X-Apivalk-Trace-Id'), 'the response header is opt-in');
    }

    public function testEachRequestGetsItsOwnTraceId(): void
    {
        $router = $this->createStub(AbstractRouter::class);
        $router->method('match')->willReturn(new NotFoundApivalkResponse());
        $config = new ApivalkConfiguration($router);
        $config->enableTraceIdInResponseHeaders();

        $apivalk = new Apivalk($config);

        $first = $apivalk->handle(new ServerRequest('GET', '/a'))->getHeaderLine('X-Apivalk-Trace-Id');
        $second = $apivalk->handle(new ServerRequest('GET', '/b'))->getHeaderLine('X-Apivalk-Trace-Id');

        $this->assertMatchesRegularExpression(self::UUID_V7, $first);
        $this->assertNotSame($first, $second);
    }

    public function testTheTraceIdHeaderNameIsConfigurableAndTheGlobalStackSeesTheId(): void
    {
        $router = $this->createStub(AbstractRouter::class);
        $config = new ApivalkConfiguration($router);
        $config->enableTraceIdInResponseHeaders('X-Request-Id');
        $config->getGlobalMiddlewareStack()->add(new class implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                // before routing there is no ApivalkContext, the id is on the request already
                return new Response(204, ['X-Global' => (string)ApivalkTraceId::fromRequest($request)]);
            }
        });

        $response = new Apivalk($config)->handle(new ServerRequest('OPTIONS', '/'));

        $this->assertSame($response->getHeaderLine('X-Global'), $response->getHeaderLine('X-Request-Id'));
        $this->assertMatchesRegularExpression(self::UUID_V7, $response->getHeaderLine('X-Request-Id'));
    }

    public function testTheExceptionHandlerAndTheLogShareTheTraceId(): void
    {
        $router = $this->createStub(AbstractRouter::class);
        $router->method('match')->willThrowException(new \RuntimeException('database is gone'));
        $loggedTraceId = null;
        $logger = $this->createStub(LoggerInterface::class);
        $logger->method('error')->willReturnCallback(
            static function (string $message, array $context) use (&$loggedTraceId): void {
                $loggedTraceId = $context['apivalk_trace_id'];
            }
        );
        $exceptionHandler = static fn(\Throwable $throwable, ServerRequestInterface $request): AbstractApivalkResponse
            => new BadRequestApivalkResponse()->setErrorMessage((string)ApivalkTraceId::fromRequest($request));

        $response = new Apivalk(new ApivalkConfiguration($router, $exceptionHandler, null, $logger))
            ->handle(new ServerRequest('GET', '/'));

        $this->assertSame(\sprintf('{"error":{"key":"bad_request","message":"%s"}}', $loggedTraceId), (string)$response->getBody());
    }

    public function testResponsesAreBuiltWithTheConfiguredPsr17Factories(): void
    {
        $nyholm = new Psr17Factory();
        $responseFactory = $this->createMock(ResponseFactoryInterface::class);
        $responseFactory->expects($this->once())->method('createResponse')->with(404)->willReturn(new Response(404));
        $streamFactory = $this->createMock(StreamFactoryInterface::class);
        $streamFactory->expects($this->once())->method('createStream')->willReturnCallback($nyholm->createStream(...));

        $router = $this->createStub(AbstractRouter::class);
        $router->method('match')->willReturn(new NotFoundApivalkResponse());
        $config = new ApivalkConfiguration($router);
        $config->setResponseFactory($responseFactory);
        $config->setStreamFactory($streamFactory);

        $response = new Apivalk($config)->handle(new ServerRequest('GET', '/missing'));

        $this->assertSame('{"error":{"key":"not_found","message":"Not found"}}', (string)$response->getBody());
    }

    public function testControllersComeFromTheConfiguredContainer(): void
    {
        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturn(true);
        $container->method('get')->willReturn(new ContainerBuiltController('built by the container'));

        $router = $this->createStub(AbstractRouter::class);
        $router->method('match')->willReturn(new RouteMatch(ContainerBuiltController::getRoute(), ContainerBuiltController::class));

        $response = new Apivalk(new ApivalkConfiguration($router, null, $container))->handle(new ServerRequest('GET', '/hello'));

        $this->assertSame('{"error":{"key":"bad_request","message":"built by the container"}}', (string)$response->getBody());
    }

    public function testAConfiguredControllerFactoryWinsOverTheContainer(): void
    {
        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->never())->method('get');

        $controllerFactory = $this->createStub(ApivalkControllerFactoryInterface::class);
        $controllerFactory->method('create')
            ->willReturn(new ContainerBuiltController('built by the configured factory'));

        $router = $this->createStub(AbstractRouter::class);
        $router->method('match')->willReturn(new RouteMatch(ContainerBuiltController::getRoute(), ContainerBuiltController::class));
        $config = new ApivalkConfiguration($router, null, $container);
        $config->setControllerFactory($controllerFactory);

        $response = new Apivalk($config)->handle(new ServerRequest('GET', '/hello'));

        $this->assertSame('{"error":{"key":"bad_request","message":"built by the configured factory"}}', (string)$response->getBody());
    }

    #[RunInSeparateProcess]
    public function testRunReadsTheRequestFromTheGlobalsAndSendsTheResponse(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/missing';
        $router = $this->createStub(AbstractRouter::class);
        $router->method('match')->willReturnCallback(
            static fn(ServerRequestInterface $request): NotFoundApivalkResponse
                => new NotFoundApivalkResponse()->setErrorMessage('No route for ' . $request->getUri()->getPath())
        );

        ob_start();
        new Apivalk(new ApivalkConfiguration($router))->run();

        $this->assertSame('{"error":{"key":"not_found","message":"No route for \/missing"}}', ob_get_clean());
    }

    #[RunInSeparateProcess]
    public function testRunAnswersARequestNyholmCannotRepresentWithA400(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/';
        $_SERVER['HTTP_HOST'] = 'example.com:99999';
        $router = $this->createMock(AbstractRouter::class);
        $router->expects($this->never())->method('match');
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('warning')
            ->with(
                $this->stringStartsWith('Malformed request rejected: Invalid port: 99999'),
                $this->callback(static fn(array $context): bool
                    => preg_match(self::UUID_V7, (string)$context['apivalk_trace_id']) === 1)
            );

        ob_start();
        new Apivalk(new ApivalkConfiguration($router, null, null, $logger))->run();

        $this->assertSame('{"error":{"key":"bad_request","message":"Bad request"}}', ob_get_clean());
        $this->assertSame(400, http_response_code());
    }
}

final class ThrowingController extends AbstractApivalkController
{
    public static function getRoute(): Route
    {
        return Route::get('/explode');
    }

    public function __invoke(ResourceRequest $request): BadRequestApivalkResponse
    {
        throw new \RuntimeException('controller failed');
    }
}

final class AttributeEchoController extends AbstractApivalkController
{
    public static function getRoute(): Route
    {
        return Route::get('/echo');
    }

    public function __invoke(ResourceRequest $request): BadRequestApivalkResponse
    {
        $serverRequest = $request->getServerRequest();

        return new BadRequestApivalkResponse()->setErrorMessage(
            $serverRequest->getAttribute('request_id') . ' ' . $serverRequest->getAttribute('tenant')
        );
    }
}

final class TraceIdEchoController extends AbstractApivalkController
{
    public static function getRoute(): Route
    {
        return Route::get('/trace');
    }

    public function __invoke(ResourceRequest $request): BadRequestApivalkResponse
    {
        return new BadRequestApivalkResponse()->setErrorMessage($request->getApivalkTraceId());
    }
}

/** Needs a constructor argument, so only a container can build it. */
final class ContainerBuiltController extends AbstractApivalkController
{
    public function __construct(private readonly string $greeting)
    {
    }

    public static function getRoute(): Route
    {
        return Route::get('/hello');
    }

    public function __invoke(ResourceRequest $request): BadRequestApivalkResponse
    {
        return new BadRequestApivalkResponse()->setErrorMessage($this->greeting);
    }
}
