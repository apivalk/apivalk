<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http;

use apivalk\apivalk\Http\ApivalkTraceId;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

final class ApivalkTraceIdTest extends TestCase
{
    public function testAGeneratedIdIsAUuidV7(): void
    {
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            ApivalkTraceId::generate()
        );
    }

    public function testTheLeadingBitsAreTheCurrentTimeInMilliseconds(): void
    {
        $before = (int)(microtime(true) * 1000);
        $traceId = ApivalkTraceId::generate();
        $after = (int)(microtime(true) * 1000);

        $milliseconds = (int)hexdec(str_replace('-', '', substr($traceId, 0, 13)));

        $this->assertGreaterThanOrEqual($before, $milliseconds);
        $this->assertLessThanOrEqual($after, $milliseconds);
    }

    public function testIdsAreUnique(): void
    {
        $ids = array_map(ApivalkTraceId::generate(...), range(1, 1000));

        $this->assertCount(1000, array_unique($ids));
    }

    public function testTheIdIsReadFromTheRequestAttribute(): void
    {
        $request = new ServerRequest('GET', '/');

        $this->assertNull(ApivalkTraceId::fromRequest($request));
        $this->assertSame('abc', ApivalkTraceId::fromRequest($request->withAttribute(ApivalkTraceId::ATTRIBUTE, 'abc')));
    }
}
