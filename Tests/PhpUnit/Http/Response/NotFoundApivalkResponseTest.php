<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Response;

use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Http\Response\NotFoundApivalkResponse;

final class NotFoundApivalkResponseTest extends TestCase
{
    public function testResponse(): void
    {
        $response = new NotFoundApivalkResponse();
        $this->assertSame(404, $response->getStatusCode());
        $this->assertEquals(['error' => 'Not found'], $response->toArray());
    }

    public function testGetDocumentation(): void
    {
        $doc = NotFoundApivalkResponse::getDocumentation();
        $this->assertSame('Not found', $doc->getDescription());
    }
}
