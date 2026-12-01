<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Documentation\OpenAPI\Generator;

use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Documentation\OpenAPI\Generator\MediaTypeGenerator;
use apivalk\apivalk\Documentation\OpenAPI\Object\SchemaObject;

final class MediaTypeGeneratorTest extends TestCase
{
    public function testMediaTypeGenerator(): void
    {
        $generator = new MediaTypeGenerator();
        $schema = $this->createStub(SchemaObject::class);
        $mediaType = $generator->generate('application/json', $schema);
        
        $this->assertSame('application/json', $mediaType->getMediaType());
        $this->assertSame($schema, $mediaType->getSchema());
    }
}
