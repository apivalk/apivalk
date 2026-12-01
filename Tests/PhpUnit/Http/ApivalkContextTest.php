<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http;

use apivalk\apivalk\Http\ApivalkContext;
use apivalk\apivalk\Http\Controller\AbstractApivalkController;
use apivalk\apivalk\Http\Request\ApivalkRequestInterface;
use apivalk\apivalk\Http\Response\NotFoundApivalkResponse;
use apivalk\apivalk\Http\Response\Responder;
use apivalk\apivalk\Router\Route\Route;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

final class ApivalkContextTest extends TestCase
{
    public function testTheContextTravelsWithTheRequest(): void
    {
        $factory = new Psr17Factory();
        $route = Route::get('/animals');
        $typedRequest = $this->createStub(ApivalkRequestInterface::class);
        $context = new ApivalkContext($route, AbstractApivalkController::class, $typedRequest, new Responder($factory, $factory));

        $found = ApivalkContext::fromRequest($context->attachTo(new ServerRequest('GET', '/animals')));

        $this->assertSame($route, $found->getRoute());
        $this->assertSame(AbstractApivalkController::class, $found->getControllerClass());
        $this->assertSame($typedRequest, $found->getRequest());
        $this->assertSame(404, $found->respond(new NotFoundApivalkResponse())->getStatusCode());
    }

    public function testARequestApivalkDidNotRouteHasNoContext(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageIsOrContains('getMiddlewareStack()');

        ApivalkContext::fromRequest(new ServerRequest('GET', '/'));
    }
}
