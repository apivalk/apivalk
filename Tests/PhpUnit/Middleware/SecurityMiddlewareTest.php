<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Middleware;

use PHPUnit\Framework\Attributes\DataProvider;
use apivalk\apivalk\Documentation\OpenAPI\Object\SecuritySchemeTypeEnum;
use PHPUnit\Framework\MockObject\Stub;
use apivalk\apivalk\Documentation\OpenAPI\Object\SecuritySchemeObject;
use apivalk\apivalk\Http\Controller\AbstractApivalkController;
use apivalk\apivalk\Http\Request\ApivalkRequestInterface;
use apivalk\apivalk\Http\Response\AbstractApivalkResponse;
use apivalk\apivalk\Http\Response\ForbiddenApivalkResponse;
use apivalk\apivalk\Http\Response\NotFoundApivalkResponse;
use apivalk\apivalk\Http\Response\UnauthorizedApivalkResponse;
use apivalk\apivalk\Middleware\SecurityMiddleware;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Security\AuthIdentity\AbstractAuthIdentity;
use apivalk\apivalk\Security\AuthIdentity\GuestAuthIdentity;
use apivalk\apivalk\Security\AuthIdentity\JwtAuthIdentity;
use apivalk\apivalk\Security\RouteAuthorization;
use apivalk\apivalk\Security\SecuritySchemeCollection;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

final class SecurityMiddlewareTest extends TestCase
{
    use MiddlewareTestTrait;

    private SecurityMiddleware $middleware;

    protected function setUp(): void
    {
        $schemes = new SecuritySchemeCollection();
        $schemes->add(SecuritySchemeObject::http('Bearer', 'bearer'));
        $schemes->add(SecuritySchemeObject::http('BearerDev', 'bearer', null, null, ['dev-client', 'mobile-client']));

        $this->middleware = new SecurityMiddleware($schemes);
    }

    public function testPublicRoute_allowsEveryone(): void
    {
        $route = $this->mockRoute(null);

        $request = $this->createStub(ApivalkRequestInterface::class);
        $result = $this->runMiddleware($this->middleware, $request, $route);

        $this->assertSame(self::HANDED_ON, $result->getStatusCode());
    }

    public function testProtectedRoute_requiresAuthenticated_evenIfNoRequirements(): void
    {
        $routeAuthorization = new RouteAuthorization('Bearer'); // not null => requires authenticated
        $route = $this->mockRoute($routeAuthorization);

        $request = $this->createStub(ApivalkRequestInterface::class);
        $request->method('getAuthIdentity')->willReturn(new GuestAuthIdentity([]));

        $result = $this->runMiddleware($this->middleware, $request, $route);

        $this->assertSame(401, $result->getStatusCode());
    }

    public function testAuthorized_whenAllScopesAndPermissionsGranted(): void
    {
        $routeAuthorization = new RouteAuthorization('Bearer', ['read'], ['asset:view']);
        $route = $this->mockRoute($routeAuthorization);

        $identity = $this->createStub(AbstractAuthIdentity::class);
        $identity->method('isAuthenticated')->willReturn(true);
        $identity->method('isScopeGranted')->willReturn(true);
        $identity->method('isPermissionGranted')->willReturn(true);

        $request = $this->createStub(ApivalkRequestInterface::class);
        $request->method('getAuthIdentity')->willReturn($identity);

        $result = $this->runMiddleware($this->middleware, $request, $route);

        $this->assertSame(self::HANDED_ON, $result->getStatusCode());
    }

    public function testMissingScope_returnsUnauthorized_forGuest(): void
    {
        $routeAuthorization = new RouteAuthorization('Bearer', ['read']);
        $route = $this->mockRoute($routeAuthorization);

        $request = $this->createStub(ApivalkRequestInterface::class);
        $request->method('getAuthIdentity')->willReturn(new GuestAuthIdentity([]));

        $result = $this->runMiddleware($this->middleware, $request, $route);

        $this->assertSame(401, $result->getStatusCode());
    }

    public function testMissingScope_returnsForbidden_forAuthenticated(): void
    {
        $routeAuthorization = new RouteAuthorization('Bearer', ['write']);
        $route = $this->mockRoute($routeAuthorization);

        $identity = $this->createMock(AbstractAuthIdentity::class);
        $identity->method('isAuthenticated')->willReturn(true);
        $identity->expects($this->atLeastOnce())->method('isScopeGranted')->with('write')->willReturn(false);

        $request = $this->createStub(ApivalkRequestInterface::class);
        $request->method('getAuthIdentity')->willReturn($identity);

        $result = $this->runMiddleware($this->middleware, $request, $route);

        $this->assertSame(403, $result->getStatusCode());
    }

    public function testMissingPermission_returnsForbidden_forAuthenticated(): void
    {
        $routeAuthorization = new RouteAuthorization('Bearer', [], ['asset:update']);
        $route = $this->mockRoute($routeAuthorization);

        $identity = $this->createMock(AbstractAuthIdentity::class);
        $identity->method('isAuthenticated')->willReturn(true);
        $identity->expects($this->atLeastOnce())->method('isPermissionGranted')->with('asset:update')->willReturn(false);

        $request = $this->createStub(ApivalkRequestInterface::class);
        $request->method('getAuthIdentity')->willReturn($identity);

        $result = $this->runMiddleware($this->middleware, $request, $route);

        $this->assertSame(403, $result->getStatusCode());
    }

    public function testMissingPermission_returnsUnauthorized_forGuest(): void
    {
        $routeAuthorization = new RouteAuthorization('Bearer', [], ['asset:update']);
        $route = $this->mockRoute($routeAuthorization);

        $request = $this->createStub(ApivalkRequestInterface::class);
        $request->method('getAuthIdentity')->willReturn(new GuestAuthIdentity([]));

        $result = $this->runMiddleware($this->middleware, $request, $route);

        $this->assertSame(401, $result->getStatusCode());
    }

    public function testSchemeAudienceGranted_callsNext(): void
    {
        $routeAuthorization = new RouteAuthorization('BearerDev', [], ['asset:update']);
        $route = $this->mockRoute($routeAuthorization);

        $identity = new JwtAuthIdentity(null, null, null, [], ['asset:update'], ['dev-client']);

        $request = $this->createStub(ApivalkRequestInterface::class);
        $request->method('getAuthIdentity')->willReturn($identity);
        $result = $this->runMiddleware($this->middleware, $request, $route);

        $this->assertSame(self::HANDED_ON, $result->getStatusCode());
    }

    public function testOneOfSeveralSchemeAudiences_isEnough(): void
    {
        $routeAuthorization = new RouteAuthorization('BearerDev', [], ['asset:update']);
        $route = $this->mockRoute($routeAuthorization);

        $identity = new JwtAuthIdentity(null, null, null, [], ['asset:update'], ['staging-client', 'mobile-client']);

        $request = $this->createStub(ApivalkRequestInterface::class);
        $request->method('getAuthIdentity')->willReturn($identity);
        $result = $this->runMiddleware($this->middleware, $request, $route);

        $this->assertSame(self::HANDED_ON, $result->getStatusCode());
    }

    public function testWrongAudience_returnsUnauthorized(): void
    {
        $routeAuthorization = new RouteAuthorization('BearerDev', [], ['asset:update']);
        $route = $this->mockRoute($routeAuthorization);

        $identity = new JwtAuthIdentity(null, null, null, [], ['asset:update'], ['staging-client']);

        $request = $this->createStub(ApivalkRequestInterface::class);
        $request->method('getAuthIdentity')->willReturn($identity);

        $result = $this->runMiddleware($this->middleware, $request, $route);

        $this->assertSame(401, $result->getStatusCode());
    }

    public function testTokenWithoutAudiences_isRejected_whenSchemeRequiresOne(): void
    {
        $routeAuthorization = new RouteAuthorization('BearerDev', [], ['asset:update']);
        $route = $this->mockRoute($routeAuthorization);

        $identity = new JwtAuthIdentity(null, null, null, [], ['asset:update']);

        $request = $this->createStub(ApivalkRequestInterface::class);
        $request->method('getAuthIdentity')->willReturn($identity);

        $result = $this->runMiddleware($this->middleware, $request, $route);

        $this->assertSame(401, $result->getStatusCode());
    }

    /**
     * A foreign token must not learn which scope it is missing, so the audience decides first.
     */
    public function testWrongAudienceAndMissingScope_returnsUnauthorizedNotForbidden(): void
    {
        $routeAuthorization = new RouteAuthorization('BearerDev', ['write'], []);
        $route = $this->mockRoute($routeAuthorization);

        $identity = new JwtAuthIdentity(null, null, null, [], [], ['staging-client']);

        $request = $this->createStub(ApivalkRequestInterface::class);
        $request->method('getAuthIdentity')->willReturn($identity);

        $result = $this->runMiddleware($this->middleware, $request, $route);

        $this->assertSame(401, $result->getStatusCode());
    }

    public function testUnknownSecurityScheme_throws(): void
    {
        $route = $this->mockRoute(new RouteAuthorization('NotRegistered'));

        $identity = new JwtAuthIdentity(null, null, null, [], []);

        $request = $this->createStub(ApivalkRequestInterface::class);
        $request->method('getAuthIdentity')->willReturn($identity);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageIsOrContains('NotRegistered');

        $this->runMiddleware($this->middleware, $request, $route);
    }

    /** RFC 9110 section 11.6.1: a 401 carries at least one challenge. */
    public function testAGuestIsChallengedWithTheSchemeOfTheRoute(): void
    {
        $result = $this->runMiddleware($this->middleware, $this->guestRequest(), $this->mockRoute(new RouteAuthorization('Bearer')));

        $this->assertSame(401, $result->getStatusCode());
        $this->assertSame('Bearer', $result->getHeaderLine('WWW-Authenticate'));
    }

    /** RFC 6750 section 3.1: a token that was sent but is not accepted is reported as invalid_token. */
    public function testATokenTheAuthenticatorRejectedIsReportedAsInvalid(): void
    {
        $result = $this->runMiddleware(
            $this->middleware,
            $this->guestRequest(),
            $this->mockRoute(new RouteAuthorization('Bearer')),
            new ServerRequest('GET', '/', ['Authorization' => 'Bearer expired-token'])
        );

        $this->assertSame('Bearer error="invalid_token"', $result->getHeaderLine('WWW-Authenticate'));
    }

    public function testATokenForAnotherAudienceIsReportedAsInvalid(): void
    {
        $request = $this->createStub(ApivalkRequestInterface::class);
        $request->method('getAuthIdentity')->willReturn(new JwtAuthIdentity(null, null, null, [], [], ['staging-client']));

        $result = $this->runMiddleware($this->middleware, $request, $this->mockRoute(new RouteAuthorization('BearerDev')));

        $this->assertSame(401, $result->getStatusCode());
        $this->assertSame('Bearer error="invalid_token"', $result->getHeaderLine('WWW-Authenticate'));
    }

    public function testOtherSchemesAreChallengedWithTheirOwnName(): void
    {
        $schemes = new SecuritySchemeCollection();
        $schemes->add(SecuritySchemeObject::http('Basic', 'basic'));
        $schemes->add(SecuritySchemeObject::apiKey('ApiKeyAuth', 'header'));

        $middleware = new SecurityMiddleware($schemes);

        $basic = $this->runMiddleware($middleware, $this->guestRequest(), $this->mockRoute(new RouteAuthorization('Basic')));
        $apiKey = $this->runMiddleware($middleware, $this->guestRequest(), $this->mockRoute(new RouteAuthorization('ApiKeyAuth')));

        $this->assertSame('Basic', $basic->getHeaderLine('WWW-Authenticate'));
        $this->assertSame('ApiKey', $apiKey->getHeaderLine('WWW-Authenticate'));
    }

    /** @return \Iterator<string, array{SecuritySchemeTypeEnum, string}> */
    public static function tokenAndCertificateSchemes(): \Iterator
    {
        yield 'OAuth2' => [SecuritySchemeTypeEnum::OAuth2, 'Bearer'];
        yield 'OpenID Connect' => [SecuritySchemeTypeEnum::OpenIdConnect, 'Bearer'];
        yield 'mutual TLS' => [SecuritySchemeTypeEnum::MutualTls, 'MutualTLS'];
    }

    #[DataProvider('tokenAndCertificateSchemes')]
    public function testOAuthOpenIdAndMutualTlsAreChallengedByTheirTokenType(
        SecuritySchemeTypeEnum $type,
        string $challenge
    ): void {
        $middleware = new SecurityMiddleware($this->schemesWith($type));
        $route = $this->mockRoute(new RouteAuthorization('Scheme'));

        $result = $this->runMiddleware($middleware, $this->guestRequest(), $route);

        $this->assertSame($challenge, $result->getHeaderLine('WWW-Authenticate'));
    }

    public function testARejectedOAuthTokenIsReportedAsInvalid(): void
    {
        $middleware = new SecurityMiddleware($this->schemesWith(SecuritySchemeTypeEnum::OAuth2));

        $result = $this->runMiddleware(
            $middleware,
            $this->guestRequest(),
            $this->mockRoute(new RouteAuthorization('Scheme')),
            new ServerRequest('GET', '/', ['Authorization' => 'Bearer revoked-token'])
        );

        $this->assertSame('Bearer error="invalid_token"', $result->getHeaderLine('WWW-Authenticate'));
    }

    /** RFC 6750 section 3.1: credentials of another scheme are no rejected bearer token. */
    public function testCredentialsOfAnotherSchemeGetTheBareChallenge(): void
    {
        $result = $this->runMiddleware(
            $this->middleware,
            $this->guestRequest(),
            $this->mockRoute(new RouteAuthorization('Bearer')),
            new ServerRequest('GET', '/', ['Authorization' => 'Basic dXNlcjpwYXNz'])
        );

        $this->assertSame('Bearer', $result->getHeaderLine('WWW-Authenticate'));
    }

    public function testA403CarriesNoChallenge(): void
    {
        $request = $this->createStub(ApivalkRequestInterface::class);
        $request->method('getAuthIdentity')->willReturn(new JwtAuthIdentity(null, null, null, [], []));

        $result = $this->runMiddleware($this->middleware, $request, $this->mockRoute(new RouteAuthorization('Bearer', ['admin'])));

        $this->assertSame(403, $result->getStatusCode());
        $this->assertFalse($result->hasHeader('WWW-Authenticate'));
    }

    private function schemesWith(SecuritySchemeTypeEnum $type): SecuritySchemeCollection
    {
        $schemes = new SecuritySchemeCollection();
        $schemes->add(new SecuritySchemeObject($type, 'Scheme', null, null, null, null, null, null));

        return $schemes;
    }

    private function guestRequest(): ApivalkRequestInterface
    {
        $request = $this->createStub(ApivalkRequestInterface::class);
        $request->method('getAuthIdentity')->willReturn(new GuestAuthIdentity([]));

        return $request;
    }

    private function mockRoute(?RouteAuthorization $routeAuthorization): Route
    {
        $route = $this->createStub(Route::class);
        $route->method('getRouteAuthorization')->willReturn($routeAuthorization);

        return $route;
    }
}
