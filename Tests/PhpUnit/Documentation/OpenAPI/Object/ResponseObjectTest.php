<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Documentation\OpenAPI\Object;

use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Documentation\OpenAPI\Object\ResponseObject;
use apivalk\apivalk\Documentation\OpenAPI\Object\MediaTypeObject;
use apivalk\apivalk\Documentation\OpenAPI\Object\HeaderObject;

final class ResponseObjectTest extends TestCase
{
    public function testResponseObjectToArray(): void
    {
        $mediaType = $this->createStub(MediaTypeObject::class);
        $mediaType->method('toArray')->willReturn([
            'application/json' => [
                'schema' => ['type' => 'object']
            ]
        ]);

        $header = new HeaderObject('Test header description');

        $response = new ResponseObject(
            200,
            $mediaType,
            'OK',
            ['X-Test' => $header]
        );

        $result = $response->toArray();

        $this->assertArrayHasKey(200, $result);
        $this->assertEquals('OK', $result[200]['description']);
        $this->assertArrayHasKey('X-Test', $result[200]['headers']);
        $this->assertEquals(
            ['description' => 'Test header description', 'required' => false],
            $result[200]['headers']['X-Test']
        );
        $this->assertArrayHasKey('content', $result[200]);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('OK', $response->getDescription());
        $this->assertSame($mediaType, $response->getContent());
        $this->assertCount(1, $response->getHeaders());
    }

    public function testResponseObjectMinimal(): void
    {
        $response = new ResponseObject(204);
        
        $result = $response->toArray();

        $this->assertArrayHasKey(204, $result);
        $this->assertArrayHasKey('description', $result[204]);
        $this->assertSame('', $result[204]['description']);
    }
}
