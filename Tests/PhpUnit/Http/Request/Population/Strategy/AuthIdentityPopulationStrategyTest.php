<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Request\Population\Strategy;

use apivalk\apivalk\Documentation\ApivalkRequestDocumentation;
use apivalk\apivalk\Http\Request\AbstractApivalkRequest;
use apivalk\apivalk\Http\Request\Population\RequestPopulationContext;
use apivalk\apivalk\Http\Request\Population\Strategy\AuthIdentityPopulationStrategy;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Security\AuthIdentity\AbstractAuthIdentity;
use apivalk\apivalk\Security\AuthIdentity\GuestAuthIdentity;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

final class AuthIdentityPopulationStrategyTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $query = [];

    /** @var array<string, string> */
    private array $serverParams = [];

    private function serverRequest(): ServerRequest
    {
        return new ServerRequest('GET', '/', [], null, '1.1', $this->serverParams)->withQueryParams($this->query);
    }

    public function testSetsGuestAuthIdentityByDefault(): void
    {
        $route = Route::get('/api/v1/animals');

        $request = $this->makeRequest();
        $strategy = new AuthIdentityPopulationStrategy();
        $strategy->populate($request, new RequestPopulationContext($route, new ApivalkRequestDocumentation(), $this->serverRequest()));

        $this->assertInstanceOf(GuestAuthIdentity::class, $request->getAuthIdentity());
    }

    private function makeRequest(): AbstractApivalkRequest
    {
        return new class extends AbstractApivalkRequest {
            private ?AbstractAuthIdentity $identity = null;

            public static function getDocumentation(): ApivalkRequestDocumentation
            {
                return new ApivalkRequestDocumentation();
            }

            public function setAuthIdentity(AbstractAuthIdentity $authIdentity): void
            {
                $this->identity = $authIdentity;
            }

            public function getAuthIdentity(): AbstractAuthIdentity
            {
                return $this->identity;
            }
        };
    }
}
