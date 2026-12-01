<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Router\RateLimit;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Http\Request\ApivalkRequestInterface;
use apivalk\apivalk\Router\RateLimit\RateLimitContext;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Security\AuthIdentity\AbstractAuthIdentity;
use PHPUnit\Framework\TestCase;

final class RateLimitContextTest extends TestCase
{
    public function testGetters(): void
    {
        $authIdentity = $this->createStub(AbstractAuthIdentity::class);
        $context = new RateLimitContext('1.1.1.1', $authIdentity, '/test', 'GET');

        $this->assertSame('1.1.1.1', $context->getIp());
        $this->assertSame($authIdentity, $context->getAuthIdentity());
        $this->assertSame('/test', $context->getRoute());
        $this->assertSame('GET', $context->getMethod());
    }

    public function testByRequest(): void
    {
        $route = $this->createStub(Route::class);
        $route->method('getUrl')->willReturn('/test');

        $authIdentity = $this->createStub(AbstractAuthIdentity::class);
        $method = HttpMethodEnum::Post;

        $request = $this->createStub(ApivalkRequestInterface::class);
        $request->method('getIp')->willReturn('2.2.2.2');
        $request->method('getAuthIdentity')->willReturn($authIdentity);
        $request->method('getMethod')->willReturn($method);

        $context = RateLimitContext::byRequest($route, $request);

        $this->assertSame('2.2.2.2', $context->getIp());
        $this->assertSame($authIdentity, $context->getAuthIdentity());
        $this->assertSame('/test', $context->getRoute());
        $this->assertSame('POST', $context->getMethod());
    }
}
