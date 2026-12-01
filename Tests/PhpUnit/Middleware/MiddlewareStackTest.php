<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Middleware;

use apivalk\apivalk\Middleware\MiddlewareStack;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class MiddlewareStackTest extends TestCase
{
    public function testAnEmptyStackGoesStraightToTheFinalHandler(): void
    {
        $response = new MiddlewareStack()->handle(new ServerRequest('GET', '/'), $this->finalHandler(new Response(200)));

        $this->assertSame(200, $response->getStatusCode());
    }

    public function testMiddlewareRunsInTheOrderItWasAdded(): void
    {
        $stack = new MiddlewareStack();
        $stack->add($this->tagging('first'));
        $stack->add($this->tagging('second'));

        $response = $stack->handle(new ServerRequest('GET', '/'), $this->finalHandler(new Response(200)));

        // The first middleware sees the request first and the response last.
        $this->assertSame(['second', 'first'], $response->getHeader('X-Tag'));
        $this->assertSame(['first', 'second'], explode(',', $response->getHeaderLine('X-Seen-By')));
    }

    public function testAMiddlewareCanAnswerWithoutCallingTheRest(): void
    {
        $stack = new MiddlewareStack();
        $stack->add(new class implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return new Response(401);
            }
        });
        $stack->add($this->tagging('never'));

        $finalHandler = $this->createMock(RequestHandlerInterface::class);
        $finalHandler->expects($this->never())->method('handle');

        $this->assertSame(401, $stack->handle(new ServerRequest('GET', '/'), $finalHandler)->getStatusCode());
    }

    private function tagging(string $tag): MiddlewareInterface
    {
        return new readonly class($tag) implements MiddlewareInterface {
            public function __construct(private string $tag)
            {
            }

            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                $seenBy = $request->getAttribute('seen-by', []);

                return $handler->handle($request->withAttribute('seen-by', [...$seenBy, $this->tag]))
                    ->withAddedHeader('X-Tag', $this->tag);
            }
        };
    }

    private function finalHandler(ResponseInterface $response): RequestHandlerInterface
    {
        return new readonly class($response) implements RequestHandlerInterface {
            public function __construct(private ResponseInterface $response)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return $this->response->withHeader('X-Seen-By', implode(',', $request->getAttribute('seen-by', [])));
            }
        };
    }
}
