<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Response;

use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Http\Response\UnauthorizedApivalkResponse;

final class UnauthorizedApivalkResponseTest extends TestCase
{
    public function testResponse(): void
    {
        $response = new UnauthorizedApivalkResponse();
        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame(
            ['error' => ['key' => 'unauthorized', 'message' => 'Unauthorized']],
            $response->toArray()
        );
    }

    public function testGetDocumentation(): void
    {
        $doc = UnauthorizedApivalkResponse::getDocumentation();
        $this->assertNotEmpty($doc->getDescription());
    }

    public function testDocumentsTheErrorAsAnObjectWithKeyAndMessage(): void
    {
        $properties = UnauthorizedApivalkResponse::getDocumentation()->getProperties();

        $this->assertCount(1, $properties);
        $this->assertSame('error', $properties[0]->getPropertyName());
        $this->assertTrue($properties[0]->isRequired());

        $schema = $properties[0]->getDocumentationArray();
        $this->assertSame('object', $schema['type']);
        $this->assertSame(['key', 'message'], array_keys($schema['properties']));
        $this->assertSame(['key', 'message'], $schema['required']);
    }
}
