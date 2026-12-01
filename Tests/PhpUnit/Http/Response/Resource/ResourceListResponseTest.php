<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Response\Resource;

use apivalk\apivalk\Documentation\ApivalkResponseDocumentation;
use apivalk\apivalk\Http\Response\Pagination\PagePaginationResponse;
use apivalk\apivalk\Http\Response\Resource\ResourceListResponse;
use apivalk\apivalk\Tests\PhpUnit\Resource\Stub\AnimalResource;
use PHPUnit\Framework\TestCase;

final class ResourceListResponseTest extends TestCase
{
    public function testStatusCodeIs200(): void
    {
        $this->assertSame(200, ResourceListResponse::getStatusCode());
    }

    public function testToArrayContainsDataKey(): void
    {
        $resource = new AnimalResource();
        $resource->name = 'Leo';
        $resource->type = 'lion';

        $pagination = new PagePaginationResponse(1, 10, false);
        $response = new ResourceListResponse([$resource], $pagination);

        $array = $response->toArray();
        $this->assertArrayHasKey('data', $array);
        $this->assertIsArray($array['data']);
        $this->assertCount(1, $array['data']);
    }

    public function testGetDocumentationReturnsEmptyDocumentation(): void
    {
        $this->assertInstanceOf(ApivalkResponseDocumentation::class, ResourceListResponse::getDocumentation());
    }
}
