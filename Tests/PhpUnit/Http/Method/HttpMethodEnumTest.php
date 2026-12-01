<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Method;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use PHPUnit\Framework\TestCase;

final class HttpMethodEnumTest extends TestCase
{
    /**
     * The values are compared against REQUEST_METHOD and stored in the route cache, so they
     * have to stay the upper-case method names.
     */
    public function testValuesAreTheRequestMethodNames(): void
    {
        $this->assertSame(
            ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'QUERY'],
            array_column(HttpMethodEnum::cases(), 'value')
        );
    }

    public function testUnknownMethodIsRejected(): void
    {
        $this->assertNull(HttpMethodEnum::tryFrom('OPTIONS'));
        $this->assertNull(HttpMethodEnum::tryFrom('get'));
    }
}
