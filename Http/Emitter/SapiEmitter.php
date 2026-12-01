<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Emitter;

use Psr\Http\Message\ResponseInterface;

/**
 * Sends a PSR-7 response through the current SAPI (PHP-FPM, FrankenPHP, the built-in server). This is the
 * only place apivalk calls header() and writes output; a host or runtime that emits responses itself never
 * uses it.
 */
final class SapiEmitter
{
    /** Bodies are written in chunks, so a large download never has to fit into memory. */
    private const int CHUNK_SIZE = 8192;

    public function emit(ResponseInterface $response): void
    {
        $body = $response->getBody();

        try {
            $this->assertNothingWasOutputYet();

            foreach ($response->getHeaders() as $name => $values) {
                // The first value replaces what PHP queued under the same name, except for cookies: those
                // set with setcookie() or session_start() must survive alongside the response's own.
                $replace = strcasecmp($name, 'Set-Cookie') !== 0;

                foreach ($values as $index => $value) {
                    header(\sprintf('%s: %s', $name, $value), $replace && $index === 0);
                }
            }

            http_response_code($response->getStatusCode());

            if ($body->isSeekable()) {
                $body->rewind();
            }

            while (!$body->eof()) {
                echo $body->read(self::CHUNK_SIZE);
            }
        } finally {
            $body->close();
        }
    }

    /**
     * Earlier output would end up in front of the body: the response is corrupt and, with Content-Length
     * set, the client cuts off its end. Failing here leaves the caller the chance to send an error instead.
     */
    private function assertNothingWasOutputYet(): void
    {
        if (headers_sent($file, $line)) {
            throw new \LogicException(
                \sprintf('Cannot emit the response, headers were already sent by output in %s:%d', $file, $line)
            );
        }

        $bufferedBytes = ob_get_length();
        if ($bufferedBytes !== false && $bufferedBytes > 0) {
            throw new \LogicException(\sprintf(
                'Cannot emit the response, the output buffer already holds %d bytes: "%s"',
                $bufferedBytes,
                substr((string)ob_get_contents(), 0, 100)
            ));
        }
    }
}
