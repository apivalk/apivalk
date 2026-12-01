<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Documentation\OpenAPI\Object;

use apivalk\apivalk\Documentation\OpenAPI\Object\SecuritySchemeTypeEnum;
use apivalk\apivalk\Security\SecuritySchemeCollection;
use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Documentation\OpenAPI\Object\OAuthFlowsObject;
use apivalk\apivalk\Documentation\OpenAPI\Object\SecuritySchemeObject;

final class SecuritySchemeObjectTest extends TestCase
{
    public function testHttpBearerFactory(): void
    {
        $scheme = SecuritySchemeObject::http('bearer', 'bearer', 'OAuth2 Bearer Authorization', 'JWT');

        $this->assertSame(SecuritySchemeTypeEnum::Http, $scheme->getType());
        $this->assertSame('bearer', $scheme->getName());
        $this->assertSame('OAuth2 Bearer Authorization', $scheme->getDescription());
        $this->assertSame('bearer', $scheme->getScheme());
        $this->assertSame('JWT', $scheme->getBearerFormat());
        $this->assertNull($scheme->getIn());

        $result = $scheme->toArray();
        $this->assertEquals([
            'type'         => 'http',
            'description'  => 'OAuth2 Bearer Authorization',
            'scheme'       => 'bearer',
            'bearerFormat' => 'JWT',
        ], $result);
        $this->assertArrayNotHasKey('name', $result);
        $this->assertArrayNotHasKey('in', $result);
    }

    public function testHttpBasicFactory(): void
    {
        $scheme = SecuritySchemeObject::http('basic', 'basic');

        $result = $scheme->toArray();
        $this->assertEquals(['type' => 'http', 'scheme' => 'basic'], $result);
        $this->assertArrayNotHasKey('name', $result);
        $this->assertArrayNotHasKey('in', $result);
        $this->assertArrayNotHasKey('bearerFormat', $result);
    }

    public function testApiKeyFactory(): void
    {
        $scheme = SecuritySchemeObject::apiKey('api_key', 'header', 'API Key description');

        $this->assertSame(SecuritySchemeTypeEnum::ApiKey, $scheme->getType());
        $this->assertSame('api_key', $scheme->getName());
        $this->assertSame('header', $scheme->getIn());

        $result = $scheme->toArray();
        $this->assertEquals([
            'type'        => 'apiKey',
            'description' => 'API Key description',
            'name'        => 'api_key',
            'in'          => 'header',
        ], $result);
        $this->assertArrayNotHasKey('scheme', $result);
        $this->assertArrayNotHasKey('bearerFormat', $result);
    }

    public function testOauth2Factory(): void
    {
        $flows = $this->createStub(OAuthFlowsObject::class);
        $flows->method('toArray')->willReturn(['implicit' => ['authorizationUrl' => 'https://example.com/auth']]);

        $scheme = SecuritySchemeObject::oauth2('oauth2', $flows);

        $this->assertSame(SecuritySchemeTypeEnum::OAuth2, $scheme->getType());
        $this->assertSame('oauth2', $scheme->getName());
        $this->assertSame($flows, $scheme->getFlows());

        $result = $scheme->toArray();
        $this->assertEquals('oauth2', $result['type']);
        $this->assertArrayHasKey('flows', $result);
        $this->assertArrayNotHasKey('name', $result);
        $this->assertArrayNotHasKey('in', $result);
        $this->assertArrayNotHasKey('scheme', $result);
    }

    public function testOpenIdConnectFactory(): void
    {
        $scheme = SecuritySchemeObject::openIdConnect('oidc', 'https://example.com/.well-known/openid-configuration');

        $this->assertSame(SecuritySchemeTypeEnum::OpenIdConnect, $scheme->getType());
        $this->assertSame('oidc', $scheme->getName());

        $result = $scheme->toArray();
        $this->assertEquals([
            'type'             => 'openIdConnect',
            'openIdConnectUrl' => 'https://example.com/.well-known/openid-configuration',
        ], $result);
        $this->assertArrayNotHasKey('name', $result);
        $this->assertArrayNotHasKey('scheme', $result);
    }

    public function testNameIsPreservedForRouteMatching(): void
    {
        $scheme = SecuritySchemeObject::http('my-auth-scheme', 'bearer');
        $this->assertSame('my-auth-scheme', $scheme->getName());
        $this->assertArrayNotHasKey('name', $scheme->toArray());
    }

    public function testAudiencesAreEmittedAsXAudience(): void
    {
        $scheme = SecuritySchemeObject::http('bearer', 'bearer', null, 'JWT', ['dev-client', 'mobile-client']);

        $this->assertEquals(['dev-client', 'mobile-client'], $scheme->getAudiences());
        $this->assertEquals(['dev-client', 'mobile-client'], $scheme->toArray()['x-audience']);
    }

    public function testASingleAudienceStringBecomesAList(): void
    {
        $scheme = SecuritySchemeObject::http('bearer', 'bearer', null, null, 'dev-client');

        $this->assertEquals(['dev-client'], $scheme->getAudiences());
        $this->assertEquals(['dev-client'], $scheme->toArray()['x-audience']);
    }

    public function testWithoutAudiencesTheKeyIsOmitted(): void
    {
        $scheme = SecuritySchemeObject::http('bearer', 'bearer');

        $this->assertSame([], $scheme->getAudiences());
        $this->assertArrayNotHasKey('x-audience', $scheme->toArray());
    }

    public function testAudiencesWorkOnEverySchemeType(): void
    {
        $flows = $this->createStub(OAuthFlowsObject::class);
        $flows->method('toArray')->willReturn(['implicit' => ['authorizationUrl' => 'https://example.com/auth']]);

        $schemes = [
            SecuritySchemeObject::apiKey('apiKey', 'header', null, ['dev-client']),
            SecuritySchemeObject::oauth2('oauth2', $flows, null, ['dev-client']),
            SecuritySchemeObject::openIdConnect('oidc', 'https://example.com/.well-known/openid', null, ['dev-client']),
        ];

        foreach ($schemes as $scheme) {
            $this->assertEquals(['dev-client'], $scheme->toArray()['x-audience'], $scheme->getType()->value);
        }
    }

    public function testLegacyConstructorStillWorks(): void
    {
        $scheme = new SecuritySchemeObject(SecuritySchemeTypeEnum::Http, 'api', 'OAuth2 Bearer Authorization', 'header', 'bearer', 'JWT', null, null);

        $result = $scheme->toArray();
        $this->assertArrayNotHasKey('name', $result);
        $this->assertArrayNotHasKey('in', $result);
        $this->assertEquals('bearer', $result['scheme']);
        $this->assertEquals('JWT', $result['bearerFormat']);
    }

    public function testAnApiKeySchemeDocumentsTheHeaderItIsSentIn(): void
    {
        $scheme = SecuritySchemeObject::apiKey('ApiKeyAuth', 'header', parameterName: 'X-Api-Key');

        $this->assertSame('ApiKeyAuth', $scheme->getName());
        $this->assertSame('X-Api-Key', $scheme->getParameterName());
        $this->assertSame(['type' => 'apiKey', 'name' => 'X-Api-Key', 'in' => 'header'], $scheme->toArray());
    }

    public function testWithoutParameterNameTheSchemeNameIsTheHeaderName(): void
    {
        $scheme = SecuritySchemeObject::apiKey('X-Api-Key', 'header');

        $this->assertSame('X-Api-Key', $scheme->getParameterName());
        $this->assertSame('X-Api-Key', $scheme->toArray()['name']);
    }

    public function testTheSchemeIsRegisteredUnderItsNameNotItsHeader(): void
    {
        $schemes = new SecuritySchemeCollection();
        $schemes->add(SecuritySchemeObject::apiKey('ApiKeyAuth', 'header', parameterName: 'X-Api-Key'));

        $this->assertSame('X-Api-Key', $schemes->get('ApiKeyAuth')->getParameterName());
    }
}
