<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Middleware;

use apivalk\apivalk\Http\Request\ApivalkRequestInterface;
use apivalk\apivalk\Middleware\AuthenticationMiddleware;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Security\AuthIdentity\AbstractAuthIdentity;
use apivalk\apivalk\Security\Authenticator\AuthenticatorInterface;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;

final class AuthenticationMiddlewareTest extends TestCase
{
    use MiddlewareTestTrait;

    #[DataProvider('authorizationHeaderNames')]
    public function testAValidBearerTokenSetsTheIdentity(string $headerName): void
    {
        $identity = $this->createStub(AbstractAuthIdentity::class);

        $authenticator = $this->createMock(AuthenticatorInterface::class);
        $authenticator->expects($this->once())->method('authenticate')->with('valid-token')->willReturn($identity);

        $typedRequest = $this->createMock(ApivalkRequestInterface::class);
        $typedRequest->expects($this->once())->method('setAuthIdentity')->with($identity);

        $response = $this->runMiddleware(
            new AuthenticationMiddleware($authenticator),
            $typedRequest,
            $this->createStub(Route::class),
            new ServerRequest('GET', '/', [$headerName => 'Bearer valid-token'])
        );

        $this->assertSame(self::HANDED_ON, $response->getStatusCode());
    }

    public function testWithoutAuthorizationHeaderNothingIsAuthenticated(): void
    {
        $authenticator = $this->createMock(AuthenticatorInterface::class);
        $authenticator->expects($this->never())->method('authenticate');

        $typedRequest = $this->createMock(ApivalkRequestInterface::class);
        $typedRequest->expects($this->never())->method('setAuthIdentity');

        $response = $this->runMiddleware(
            new AuthenticationMiddleware($authenticator),
            $typedRequest,
            $this->createStub(Route::class)
        );

        $this->assertSame(self::HANDED_ON, $response->getStatusCode());
    }

    public function testAnInvalidTokenLeavesTheGuestIdentity(): void
    {
        $authenticator = $this->createMock(AuthenticatorInterface::class);
        $authenticator->expects($this->once())->method('authenticate')->with('invalid-token')->willReturn(null);

        $typedRequest = $this->createMock(ApivalkRequestInterface::class);
        $typedRequest->expects($this->never())->method('setAuthIdentity');

        $response = $this->runMiddleware(
            new AuthenticationMiddleware($authenticator),
            $typedRequest,
            $this->createStub(Route::class),
            new ServerRequest('GET', '/', ['Authorization' => 'Bearer invalid-token'])
        );

        $this->assertSame(self::HANDED_ON, $response->getStatusCode());
    }

    public function testTheSchemeNameIsCaseInsensitive(): void
    {
        $authenticator = $this->createMock(AuthenticatorInterface::class);
        $authenticator->expects($this->once())->method('authenticate')->with('valid-token')->willReturn(null);

        $this->runMiddleware(
            new AuthenticationMiddleware($authenticator),
            $this->createStub(ApivalkRequestInterface::class),
            $this->createStub(Route::class),
            new ServerRequest('GET', '/', ['Authorization' => 'bearer valid-token'])
        );
    }

    /** @return \Iterator<string, array{string}> */
    public static function headersWithoutABearerToken(): \Iterator
    {
        yield 'another scheme' => ['Basic dXNlcjpwYXNz'];
        yield 'Bearer later in the value' => ['Token NotBearer abc'];
        yield 'Bearer without a token' => ['Bearer '];
        yield 'token with a space' => ['Bearer abc def'];
    }

    #[DataProvider('headersWithoutABearerToken')]
    public function testAHeaderWithoutABearerTokenNeverReachesTheAuthenticator(string $authorization): void
    {
        $authenticator = $this->createMock(AuthenticatorInterface::class);
        $authenticator->expects($this->never())->method('authenticate');

        $response = $this->runMiddleware(
            new AuthenticationMiddleware($authenticator),
            $this->createStub(ApivalkRequestInterface::class),
            $this->createStub(Route::class),
            new ServerRequest('GET', '/', ['Authorization' => $authorization])
        );

        $this->assertSame(self::HANDED_ON, $response->getStatusCode());
    }

    public function testAFailingAuthenticatorIsNotSwallowed(): void
    {
        $authenticator = $this->createStub(AuthenticatorInterface::class);
        $authenticator->method('authenticate')->willThrowException(new \RuntimeException('identity provider down'));

        $this->expectExceptionMessageIsOrContains('identity provider down');

        $this->runMiddleware(
            new AuthenticationMiddleware($authenticator),
            $this->createStub(ApivalkRequestInterface::class),
            $this->createStub(Route::class),
            new ServerRequest('GET', '/', ['Authorization' => 'Bearer valid-token'])
        );
    }

    public function testInTheGlobalStackItFailsForEveryRequest(): void
    {
        $this->expectException(\LogicException::class);

        // no ApivalkContext: the global stack runs before routing
        new AuthenticationMiddleware($this->createStub(AuthenticatorInterface::class))->process(
            new ServerRequest('GET', '/'),
            $this->createStub(RequestHandlerInterface::class)
        );
    }

    /** @return \Iterator<string, array{string}> */
    public static function authorizationHeaderNames(): \Iterator
    {
        yield 'canonical' => ['Authorization'];
        yield 'lower case' => ['authorization'];
        yield 'upper case' => ['AUTHORIZATION'];
    }
}
