<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Documentation\OpenAPI\Object;

use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Documentation\OpenAPI\Object\ContactObject;

final class ContactObjectTest extends TestCase
{
    public function testToArray(): void
    {
        $contact = new ContactObject('Name', 'https://example.com', 'test@example.com');
        
        $expected = [
            'name' => 'Name',
            'url' => 'https://example.com',
            'email' => 'test@example.com'
        ];

        $this->assertEquals($expected, $contact->toArray());
        $this->assertSame('Name', $contact->getName());
        $this->assertSame('https://example.com', $contact->getUrl());
        $this->assertSame('test@example.com', $contact->getEmail());
    }
}
