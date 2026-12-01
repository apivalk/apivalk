<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Emitter;

use apivalk\apivalk\Http\Emitter\SapiEmitter;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\Stream;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

final class SapiEmitterTest extends TestCase
{
    #[RunInSeparateProcess]
    public function testEmitWritesTheWholeBodyAndClosesIt(): void
    {
        $content = str_repeat('0123456789', 3000);
        $body = Stream::create($content);

        ob_start();
        new SapiEmitter()->emit(new Response(200, ['Content-Type' => 'text/plain'], $body));
        $output = ob_get_clean();

        $this->assertSame($content, $output);
        $this->assertNull($body->detach(), 'the body is closed after emitting');
    }

    #[RunInSeparateProcess]
    public function testEmitRewindsABodyThatWasAlreadyRead(): void
    {
        $body = Stream::create('{"a":1}');
        $body->getContents();

        ob_start();
        new SapiEmitter()->emit(new Response(200, [], $body));

        $this->assertSame('{"a":1}', ob_get_clean());
    }

    #[RunInSeparateProcess]
    public function testEmitThrowsWhenOutputIsAlreadyBuffered(): void
    {
        $body = Stream::create('a,b');

        ob_start();
        echo 'Notice: stray output';

        try {
            new SapiEmitter()->emit(new Response(200, [], $body));
            $this->fail('Expected a LogicException for buffered output');
        } catch (\LogicException $logicException) {
            $this->assertStringContainsString('20 bytes', $logicException->getMessage());
            $this->assertStringContainsString('Notice: stray output', $logicException->getMessage());
        } finally {
            $this->assertSame('Notice: stray output', ob_get_clean());
        }

        $this->assertNull($body->detach(), 'the body is closed even when emitting fails');
    }

    #[RunInSeparateProcess]
    public function testEmitSendsTheStatusCode(): void
    {
        ob_start();
        new SapiEmitter()->emit(new Response(201, [], Stream::create('{}')));
        ob_end_clean();

        // The CLI records the status code but no headers; multi-value headers and cookies are checked by the
        // FrankenPHP smoke test under a real SAPI.
        $this->assertSame(201, http_response_code());
    }
}
