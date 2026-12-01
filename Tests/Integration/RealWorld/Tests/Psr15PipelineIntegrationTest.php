<?php

declare(strict_types=1);

namespace Tests\Integration\RealWorld\Tests;

use apivalk\apivalk\Http\ApivalkContext;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Tests\Integration\RealWorld\Bootstrap\ApiFactory;
use Tests\Integration\RealWorld\Bootstrap\RequestTrait;

/**
 * The RealWorld API as a PSR-15 application: its own middleware stack with a custom PSR-15 middleware in it,
 * and Apivalk as the request handler behind middleware that knows nothing about apivalk.
 */
final class Psr15PipelineIntegrationTest extends TestCase
{
    use RequestTrait;

    public function testRateLimitHeadersAreSentOnARoutedResponse(): void
    {
        $response = $this->makeRequest('GET', '/v1/api/contracts', [], [], 'admin-token');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('60', $response->getHeaderLine('X-RateLimit-Limit'));
        $this->assertSame('59', $response->getHeaderLine('X-RateLimit-Remaining'));
    }

    public function testRateLimitHeadersAreSentWhenALaterMiddlewareAnswers(): void
    {
        $response = $this->makeRequest('GET', '/v1/api/customers', ['status' => 'not_a_status'], [], 'admin-token');

        $this->assertSame(422, $response->getStatusCode());
        $this->assertNotSame('', $response->getHeaderLine('X-RateLimit-Remaining'));
    }

    public function testA404NamesItsLanguage(): void
    {
        $response = $this->makeRequest('GET', '/v1/api/does-not-exist', [], [], 'admin-token');

        $this->assertSame(404, $response->getStatusCode());
        $this->assertSame('en', $response->getHeaderLine('Content-Language'));
    }

    public function testACustomPsr15MiddlewareReadsTheRouteFromTheContext(): void
    {
        $this->apivalk->getMiddlewareStack()->add(new class implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return $handler->handle($request)
                    ->withHeader('X-Route', ApivalkContext::fromRequest($request)->getRoute()->getUrl());
            }
        });

        $response = $this->makeRequest('GET', '/v1/api/customers/42', [], [], 'admin-token');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('/v1/api/customers/{customer_id}', $response->getHeaderLine('X-Route'));
    }

    public function testTheClientIpIsReadBehindTheConfiguredTrustedProxies(): void
    {
        $this->apivalk = ApiFactory::create(trustedProxies: ['10.0.0.0/8']);
        $this->apivalk->getMiddlewareStack()->add(new class implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return $handler->handle($request)
                    ->withHeader('X-Client-Ip', (string)ApivalkContext::fromRequest($request)->getRequest()->getIp());
            }
        });

        $viaProxy = $this->send(
            'GET', '/v1/api/customers', [], null, 'admin-token', '10.0.0.7', [], null,
            ['X-Forwarded-For' => '6.6.6.6, 8.8.8.8']
        );
        $direct = $this->send(
            'GET', '/v1/api/customers', [], null, 'admin-token', '203.0.113.9', [], null,
            ['X-Forwarded-For' => '6.6.6.6']
        );

        $this->assertSame('8.8.8.8', $viaProxy->getHeaderLine('X-Client-Ip'));
        $this->assertSame('203.0.113.9', $direct->getHeaderLine('X-Client-Ip'), 'a direct client cannot pick its IP');
    }

    public function testApivalkServesAsTheHandlerBehindForeignMiddleware(): void
    {
        $foreignMiddleware = new class implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return $handler->handle($request->withHeader('Authorization', 'Bearer admin-token'))
                    ->withHeader('X-Served-By', 'host');
            }
        };

        $response = $foreignMiddleware->process(new ServerRequest('GET', '/v1/api/customers/42'), $this->apivalk);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('host', $response->getHeaderLine('X-Served-By'));
        $this->assertSame(42, $this->json($response)['data']['customer_id']);
    }
}
