<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Response;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Http\Response\InternalServerErrorApivalkResponse;

final class InternalServerErrorApivalkResponseTest extends TestCase
{
    public function testResponse(): void
    {
        $response = new InternalServerErrorApivalkResponse();
        $this->assertSame(500, $response->getStatusCode());
        $this->assertSame(
            ['error' => ['key' => 'internal_server_error', 'message' => "We've run into an unknown error, please try again later."]],
            $response->toArray()
        );
    }

    public function testGetDocumentation(): void
    {
        $doc = InternalServerErrorApivalkResponse::getDocumentation();
        $this->assertNotEmpty($doc->getDescription());
    }

    public function testDocumentsTheErrorAsAnObjectWithKeyAndMessage(): void
    {
        $properties = InternalServerErrorApivalkResponse::getDocumentation()->getProperties();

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
        $response = new InternalServerErrorApivalkResponse()->setErrorMessage($message);

        $this->assertSame(['error' => ['key' => 'internal_server_error', 'message' => $message]], $response->toArray());
    }

    /** @return \Iterator<string, array{string}> */
    public static function customMessages(): \Iterator
    {
        yield 'text' => ['Pet 42 is gone'];
        yield 'empty string' => [''];
    }

    public function testContextIsSentNextToTheError(): void
    {
        $response = new InternalServerErrorApivalkResponse();
        $response->setContext(['trace' => '#0 {main}']);

        $body = $response->toArray();

        $this->assertSame(['error', 'context'], array_keys($body));
        $this->assertSame(['key', 'message'], array_keys($body['error']));
        $this->assertSame(['trace' => '#0 {main}'], $body['context']);
    }
}
