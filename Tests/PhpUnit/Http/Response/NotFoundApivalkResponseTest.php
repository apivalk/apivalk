<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Response;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Http\Response\NotFoundApivalkResponse;

final class NotFoundApivalkResponseTest extends TestCase
{
    public function testResponse(): void
    {
        $response = new NotFoundApivalkResponse();
        $this->assertSame(404, $response->getStatusCode());
        $this->assertSame(
            ['error' => ['key' => 'not_found', 'message' => 'Not found']],
            $response->toArray()
        );
    }

    public function testGetDocumentation(): void
    {
        $doc = NotFoundApivalkResponse::getDocumentation();
        $this->assertSame('Not found', $doc->getDescription());
    }

    public function testDocumentsTheErrorAsAnObjectWithKeyAndMessage(): void
    {
        $properties = NotFoundApivalkResponse::getDocumentation()->getProperties();

        $this->assertCount(1, $properties);
        $this->assertSame('error', $properties[0]->getPropertyName());
        $this->assertTrue($properties[0]->isRequired());

        $schema = $properties[0]->getDocumentationArray();
        $this->assertSame('object', $schema['type']);
        $this->assertSame(['key', 'message'], array_keys($schema['properties']));
        $this->assertSame(['key', 'message'], $schema['required']);
    }

    #[DataProvider('customMessages')]
    public function testACustomMessageKeepsTheKey(string $message): void
    {
        $response = new NotFoundApivalkResponse()->setErrorMessage($message);

        $this->assertSame(['error' => ['key' => 'not_found', 'message' => $message]], $response->toArray());
    }

    /** @return \Iterator<string, array{string}> */
    public static function customMessages(): \Iterator
    {
        yield 'text' => ['Pet 42 is gone'];
        yield 'empty string' => [''];
    }
}
