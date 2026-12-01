<?php

declare(strict_types=1);

// Smoke test worker: the RealWorld integration API served by FrankenPHP in worker mode, built the way the
// worker guide in docs/how-to/frankenphp-worker.mdx tells consumers to do it.

use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Tests\Integration\RealWorld\Bootstrap\ApiFactory;
use Tests\Integration\RealWorld\Bootstrap\InMemoryCache;

ignore_user_abort(true);

require __DIR__ . '/../../../vendor/autoload.php';

$apivalk = ApiFactory::create(new InMemoryCache());

// Smoke only: /smoke/headers answers with a header of two values and two cookies next to one PHP queued itself,
// so the emitter's multi-value and cookie handling runs under a real SAPI.
$apivalk->getGlobalMiddlewareStack()->add(new class implements MiddlewareInterface {
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($request->getUri()->getPath() !== '/smoke/headers') {
            return $handler->handle($request);
        }

        setcookie('queued_by_php', '1');

        return new Response(204, ['X-Smoke' => ['a', 'b'], 'Set-Cookie' => ['first=1', 'second=2']]);
    }
});

// run() answers application failures, a broken exception handler and malformed requests itself. Only the
// emitter (output written before the response) or a logger that throws can still end the worker.
$handleRequest = static fn() => $apivalk->run();

$maxRequests = (int)($_SERVER['MAX_REQUESTS'] ?? 0);

for ($handled = 0; $maxRequests === 0 || $handled < $maxRequests; $handled++) {
    $keepRunning = \frankenphp_handle_request($handleRequest);

    gc_collect_cycles();

    if (!$keepRunning) {
        break;
    }
}
