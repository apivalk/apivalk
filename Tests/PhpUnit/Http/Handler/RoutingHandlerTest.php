<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Handler;

use apivalk\apivalk\Http\ApivalkContext;
use apivalk\apivalk\Http\ApivalkTraceId;
use apivalk\apivalk\Http\Controller\AbstractApivalkController;
use apivalk\apivalk\Http\Controller\ApivalkControllerFactory;
use apivalk\apivalk\Http\Handler\RoutingHandler;
use apivalk\apivalk\Http\i18n\Locale;
use apivalk\apivalk\Http\i18n\LocalizationConfiguration;
use apivalk\apivalk\Http\Request\Resource\ResourceRequest;
use apivalk\apivalk\Http\Response\BadRequestApivalkResponse;
use apivalk\apivalk\Http\Response\MethodNotAllowedApivalkResponse;
use apivalk\apivalk\Http\Response\NotFoundApivalkResponse;
use apivalk\apivalk\Http\Response\Responder;
use apivalk\apivalk\Middleware\MiddlewareStack;
use apivalk\apivalk\Router\AbstractRouter;
use apivalk\apivalk\Router\RateLimit\RateLimitResult;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Router\RouteMatch;
use apivalk\apivalk\Util\IpResolver;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class RoutingHandlerTest extends TestCase
{
    public function testA404FromTheRouterIsAnsweredWithItsLanguage(): void
    {
        $response = $this->handler(new NotFoundApivalkResponse())->handle(new ServerRequest('GET', '/missing'));

        $this->assertSame(404, $response->getStatusCode());
        $this->assertSame('en', $response->getHeaderLine('Content-Language'));
    }

    public function testA405KeepsTheAllowHeaderTheRouterSet(): void
    {
        $methodNotAllowed = new MethodNotAllowedApivalkResponse();
        $methodNotAllowed->addHeaders(['Allow' => 'GET, POST']);

        $response = $this->handler($methodNotAllowed)->handle(new ServerRequest('DELETE', '/pets'));

        $this->assertSame(405, $response->getStatusCode());
        $this->assertSame('GET, POST', $response->getHeaderLine('Allow'));
    }

    public function testTheTypedRequestCarriesLocaleIpAndTraceId(): void
    {
        $stack = new MiddlewareStack();
        $stack->add(new class implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                $typedRequest = ApivalkContext::fromRequest($request)->getRequest();

                return new Response(204, [
                    'X-Locale' => $typedRequest->getLocale()->getTag(),
                    'X-Ip' => (string)$typedRequest->getIp(),
                    'X-Trace' => $typedRequest->getApivalkTraceId(),
                ]);
            }
        });
        $serverParams = ['REMOTE_ADDR' => '203.0.113.9'];
        $request = new ServerRequest('GET', '/echo', ['Accept-Language' => 'de'], null, '1.1', $serverParams);
        $request = $request->withAttribute(ApivalkTraceId::ATTRIBUTE, 'trace-1');

        $response = $this->handler(new RouteMatch(RoutedController::getRoute(), RoutedController::class), $stack)
            ->handle($request);

        $this->assertSame('de', $response->getHeaderLine('X-Locale'));
        $this->assertSame('de', $response->getHeaderLine('Content-Language'));
        $this->assertSame('203.0.113.9', $response->getHeaderLine('X-Ip'));
        $this->assertSame('trace-1', $response->getHeaderLine('X-Trace'));
    }

    public function testRateLimitHeadersReachAResponseAMiddlewareShortCircuited(): void
    {
        $stack = new MiddlewareStack();
        $stack->add(new class implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                ApivalkContext::fromRequest($request)->getRequest()
                    ->setRateLimitResult(new RateLimitResult('api', 10, 4, 60, time() + 60));

                return new Response(401);
            }
        });

        $response = $this->handler(new RouteMatch(RoutedController::getRoute(), RoutedController::class), $stack)
            ->handle(new ServerRequest('GET', '/echo'));

        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame('4', $response->getHeaderLine('X-RateLimit-Remaining'));
    }

    public function testAFailureIsHandedToTheFailureResponderWithTheRequest(): void
    {
        $failure = new \RuntimeException('router broke');
        $router = $this->createStub(AbstractRouter::class);
        $router->method('match')->willThrowException($failure);
        $request = new ServerRequest('GET', '/x');

        $failureResponder = static fn(\Throwable $throwable, ServerRequestInterface $received): ResponseInterface
            => new Response($throwable === $failure && $received === $request ? 503 : 500);
        $handler = $this->handler(null, null, $router, $failureResponder);

        $response = $handler->handle($request);

        $this->assertSame(503, $response->getStatusCode());
        $this->assertSame('en', $response->getHeaderLine('Content-Language'));
    }

    private function handler(
        RouteMatch|NotFoundApivalkResponse|MethodNotAllowedApivalkResponse|null $match,
        ?MiddlewareStack $stack = null,
        ?AbstractRouter $router = null,
        ?\Closure $failureResponder = null
    ): RoutingHandler {
        if (!$router instanceof AbstractRouter) {
            $router = $this->createStub(AbstractRouter::class);
            $router->method('match')->willReturn($match);
        }

        $localization = new LocalizationConfiguration(Locale::en());
        $localization->addSupportedLocale(Locale::de());

        $factory = new Psr17Factory();

        return new RoutingHandler(
            $router,
            $stack ?? new MiddlewareStack(),
            new Responder($factory, $factory),
            $localization,
            new IpResolver(['10.0.0.0/8']),
            new ApivalkControllerFactory(),
            $failureResponder ?? static fn(\Throwable $throwable): ResponseInterface => new Response(500)
        );
    }
}

final class RoutedController extends AbstractApivalkController
{
    public static function getRoute(): Route
    {
        return Route::get('/echo');
    }

    public function __invoke(ResourceRequest $request): BadRequestApivalkResponse
    {
        return new BadRequestApivalkResponse();
    }
}
