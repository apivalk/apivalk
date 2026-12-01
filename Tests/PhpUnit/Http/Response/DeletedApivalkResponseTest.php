<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Response;

use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Http\Response\DeletedApivalkResponse;

final class DeletedApivalkResponseTest extends TestCase
{
    public function testResponse(): void
    {
        $response = new DeletedApivalkResponse();
        $this->assertSame(204, $response->getStatusCode());
        $this->assertEquals([], $response->toArray());
    }

    public function testGetDocumentation(): void
    {
        $doc = DeletedApivalkResponse::getDocumentation();
        $this->assertSame('Deleted', $doc->getDescription());
    }
}
