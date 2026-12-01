<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Documentation\OpenAPI\Object;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Documentation\OpenAPI\Object\OperationObject;
use apivalk\apivalk\Documentation\OpenAPI\Object\TagObject;
use apivalk\apivalk\Documentation\OpenAPI\Object\ParameterObject;
use apivalk\apivalk\Documentation\OpenAPI\Object\RequestBodyObject;
use apivalk\apivalk\Documentation\OpenAPI\Object\ResponseObject;
use apivalk\apivalk\Security\RouteAuthorization;

final class OperationObjectTest extends TestCase
{
    public function testToArray(): void
    {
        $method = HttpMethodEnum::Post;
        
        $tag = $this->createStub(TagObject::class);
        $tag->method('getName')->willReturn('User');
        
        $parameter = $this->createStub(ParameterObject::class);
        $parameter->method('toArray')->willReturn(['name' => 'id', 'in' => 'path']);
        
        $requestBody = $this->createStub(RequestBodyObject::class);
        $requestBody->method('toArray')->willReturn(['description' => 'Body']);
        
        $response = $this->createStub(ResponseObject::class);
        $response->method('toArray')->willReturn([200 => ['description' => 'Success']]);
        
        $security = $this->createStub(RouteAuthorization::class);
        $security->method('getSecuritySchemeName')->willReturn('BearerAuth');
        $security->method('getRequiredScopes')->willReturn([]);
        $security->method('getRequiredPermissions')->willReturn([]);

        $operation = new OperationObject(
            $method,
            [$tag],
            'Summary',
            'Description',
            'postUser',
            [$parameter],
            $requestBody,
            [$response],
            $security
        );

        $result = $operation->toArray();

        $this->assertEquals(['User'], $result['tags']);
        $this->assertEquals('Summary', $result['summary']);
        $this->assertEquals('postUser', $result['operationId']);
        $this->assertCount(1, $result['parameters']);
        $this->assertArrayHasKey('requestBody', $result);
        $this->assertArrayHasKey(200, $result['responses']);
        $this->assertEquals([['BearerAuth' => []]], $result['security']);
        
        $this->assertSame($method, $operation->getMethod());
        $this->assertEquals([$tag], $operation->getTags());
        $this->assertSame('Summary', $operation->getSummary());
        $this->assertSame('Description', $operation->getDescription());
        $this->assertSame('postUser', $operation->getOperationId());
        $this->assertEquals([$parameter], $operation->getParameters());
        $this->assertSame($requestBody, $operation->getRequestBody());
        $this->assertEquals([$response], $operation->getResponses());
        $this->assertSame($security, $operation->getRouteAuthorization());
    }

    public function testRequestBodyExcludedForGet(): void
    {
        $method = HttpMethodEnum::Get;
        $requestBody = $this->createStub(RequestBodyObject::class);

        $operation = new OperationObject(
            $method,
            [],
            null,
            null,
            null,
            [],
            $requestBody,
            [],
            null
        );

        $result = $operation->toArray();
        $this->assertNull($result['requestBody']);
    }
}
