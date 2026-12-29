<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Response;

use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Http\Response\MethodNotAllowedApivalkResponse;

final class MethodNotAllowedApivalkResponseTest extends TestCase
{
    public function testResponse(): void
    {
        $response = new MethodNotAllowedApivalkResponse();
        $this->assertSame(405, $response->getStatusCode());
        $this->assertSame(
            ['error' => ['key' => 'method_not_allowed', 'message' => 'Method not allowed']],
            $response->toArray()
        );
    }

    public function testGetDocumentation(): void
    {
        $doc = MethodNotAllowedApivalkResponse::getDocumentation();
        $this->assertNotEmpty($doc->getDescription());
    }

    public function testDocumentsTheErrorAsAnObjectWithKeyAndMessage(): void
    {
        $properties = MethodNotAllowedApivalkResponse::getDocumentation()->getProperties();

        $this->assertCount(1, $properties);
        $this->assertSame('error', $properties[0]->getPropertyName());
        $this->assertTrue($properties[0]->isRequired());

        $schema = $properties[0]->getDocumentationArray();
        $this->assertSame('object', $schema['type']);
        $this->assertSame(['key', 'message'], array_keys($schema['properties']));
        $this->assertSame(['key', 'message'], $schema['required']);
    }
}
