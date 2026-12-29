<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Middleware;

use apivalk\apivalk\Cache\CacheInterface;
use apivalk\apivalk\Cache\CacheItem;
use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Http\Request\ApivalkRequestInterface;
use apivalk\apivalk\Middleware\RateLimitMiddleware;
use apivalk\apivalk\Router\RateLimit\RateLimitInterface;
use apivalk\apivalk\Router\RateLimit\RateLimitResult;
use apivalk\apivalk\Router\Route\Route;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

final class RateLimitMiddlewareTest extends TestCase
{
    use MiddlewareTestTrait;

    private Stub&CacheInterface $cache;
    private RateLimitMiddleware $middleware;

    protected function setUp(): void
    {
        $this->cache = $this->createStub(CacheInterface::class);
        $this->middleware = new RateLimitMiddleware($this->cache);
    }

    public function testARouteWithoutRateLimitIsHandedOn(): void
    {
        $typedRequest = $this->createMock(ApivalkRequestInterface::class);
        $typedRequest->expects($this->never())->method('setRateLimitResult');

        $route = $this->createStub(Route::class);
        $route->method('getRateLimit')->willReturn(null);

        $this->assertSame(self::HANDED_ON, $this->runMiddleware($this->middleware, $typedRequest, $route)->getStatusCode());
    }

    public function testARequestWithinTheLimitIsHandedOnAndRecordsTheResult(): void
    {
        $typedRequest = $this->createMock(ApivalkRequestInterface::class);
        $typedRequest->method('getMethod')->willReturn(HttpMethodEnum::Get);
        $typedRequest->expects($this->once())->method('setRateLimitResult')->with($this->isInstanceOf(RateLimitResult::class));
        $this->cache->method('increment')->willReturn(new CacheItem('key', 1, 60));

        $response = $this->runMiddleware($this->middleware, $typedRequest, $this->routeLimitedTo(10));

        $this->assertSame(self::HANDED_ON, $response->getStatusCode());
    }

    public function testTheRequestThatReachesTheLimitIsHandedOn(): void
    {
        $typedRequest = $this->createStub(ApivalkRequestInterface::class);
        $typedRequest->method('getMethod')->willReturn(HttpMethodEnum::Get);
        $this->cache->method('increment')->willReturn(new CacheItem('key', 1, 60));

        $response = $this->runMiddleware($this->middleware, $typedRequest, $this->routeLimitedTo(1));

        $this->assertSame(self::HANDED_ON, $response->getStatusCode());
    }

    public function testARequestOverTheLimitIsAnswered429(): void
    {
        $typedRequest = $this->createStub(ApivalkRequestInterface::class);
        $typedRequest->method('getMethod')->willReturn(HttpMethodEnum::Get);
        $this->cache->method('increment')->willReturn(new CacheItem('key', 2, 60));

        $response = $this->runMiddleware($this->middleware, $typedRequest, $this->routeLimitedTo(1));

        $this->assertSame(429, $response->getStatusCode());
        $this->assertSame(
            ['error' => ['key' => 'too_many_requests', 'message' => 'Too many requests']],
            $this->jsonOf($response)
        );
    }

    private function routeLimitedTo(int $maxAttempts): Route
    {
        $rateLimit = $this->createStub(RateLimitInterface::class);
        $rateLimit->method('getKey')->willReturn('key');
        $rateLimit->method('getMaxAttempts')->willReturn($maxAttempts);
        $rateLimit->method('getWindowInSeconds')->willReturn(60);

        $route = $this->createStub(Route::class);
        $route->method('getRateLimit')->willReturn($rateLimit);

        return $route;
    }
}
