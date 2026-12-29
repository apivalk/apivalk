<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Response;

use apivalk\apivalk\Http\Response\ForbiddenApivalkResponse;
use apivalk\apivalk\Documentation\ApivalkResponseDocumentation;
use PHPUnit\Framework\TestCase;

final class ForbiddenApivalkResponseTest extends TestCase
{
    public function testGetDocumentation(): void
    {
        $documentation = ForbiddenApivalkResponse::getDocumentation();
        $this->assertInstanceOf(ApivalkResponseDocumentation::class, $documentation);
        $this->assertSame('Forbidden', $documentation->getDescription());
    }

    public function testGetStatusCode(): void
    {
        $this->assertSame(403, ForbiddenApivalkResponse::getStatusCode());
    }

    public function testToArray(): void
    {
        $response = new ForbiddenApivalkResponse();
        $this->assertSame(
            ['error' => ['key' => 'forbidden', 'message' => 'Forbidden']],
            $response->toArray()
        );
    }

    public function testDocumentsTheErrorAsAnObjectWithKeyAndMessage(): void
    {
        $properties = ForbiddenApivalkResponse::getDocumentation()->getProperties();

        $this->assertCount(1, $properties);
        $this->assertSame('error', $properties[0]->getPropertyName());
        $this->assertTrue($properties[0]->isRequired());

        $schema = $properties[0]->getDocumentationArray();
        $this->assertSame('object', $schema['type']);
        $this->assertSame(['key', 'message'], array_keys($schema['properties']));
        $this->assertSame(['key', 'message'], $schema['required']);
    }
}
