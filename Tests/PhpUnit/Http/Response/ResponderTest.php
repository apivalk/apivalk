<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Response;

use apivalk\apivalk\Documentation\ApivalkResponseDocumentation;
use apivalk\apivalk\Http\Response\AbstractApivalkResponse;
use apivalk\apivalk\Http\Response\FileApivalkResponse;
use apivalk\apivalk\Http\Response\Pagination\PagePaginationResponse;
use apivalk\apivalk\Http\Response\Responder;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ResponderTest extends TestCase
{
    public function testJsonResponseCarriesStatusHeadersAndThePaginationBlock(): void
    {
        $typedResponse = $this->typedResponse(201, ['data' => ['id' => 1, 'url' => 'https://example.com/a']], ['X-Custom' => 'Value']);
        $typedResponse->setPaginationResponse(new PagePaginationResponse(1, 25, false, 0));

        $response = $this->responder()->respond($typedResponse);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertSame('application/json', $response->getHeaderLine('Content-Type'));
        $this->assertSame('Value', $response->getHeaderLine('X-Custom'));
        $this->assertSame(
            '{"data":{"id":1,"url":"https:\/\/example.com\/a"},"pagination":{"page":1,"total_pages":0,"page_size":25,"has_more":false}}',
            (string)$response->getBody()
        );
    }

    public function testContentTypeOfATypedResponseIsReplacedByJson(): void
    {
        $response = $this->responder()->respond($this->typedResponse(200, [], ['content-type' => 'text/plain']));

        $this->assertSame(['application/json'], $response->getHeader('Content-Type'));
    }

    public function testNonStringHeaderValuesAreSentAsHeaderWouldPrintThem(): void
    {
        $response = $this->responder()->respond(
            $this->typedResponse(200, [], ['X-Count' => 3, 'X-Ratio' => 0.5, 'X-Yes' => true, 'X-No' => false])
        );

        $this->assertSame('3', $response->getHeaderLine('X-Count'));
        $this->assertSame('0.5', $response->getHeaderLine('X-Ratio'));
        $this->assertSame('1', $response->getHeaderLine('X-Yes'));
        $this->assertSame('', $response->getHeaderLine('X-No'));
    }

    public function testFileResponseStreamsItsContentWithItsOwnHeaders(): void
    {
        $response = $this->responder()->respond(FileApivalkResponse::fromContent('a,b', 'export.csv', 'text/csv'));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('text/csv', $response->getHeaderLine('Content-Type'));
        $this->assertSame('3', $response->getHeaderLine('Content-Length'));
        $this->assertStringStartsWith('attachment; filename="export.csv"', $response->getHeaderLine('Content-Disposition'));
        $this->assertSame('a,b', (string)$response->getBody());
    }

    public function testInvalidUtf8EchoedFromTheClientDoesNotTurnTheResponseIntoA500(): void
    {
        $response = $this->responder()->respond($this->typedResponse(422, ['parameter' => "order_by[\xFF]"], []));

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame('{"parameter":"order_by[\ufffd]"}', (string)$response->getBody());
    }

    public function testJsonThatCannotBeEncodedThrows(): void
    {
        $this->expectException(\JsonException::class);

        (void)$this->responder()->respond($this->typedResponse(200, ['ratio' => NAN], []));
    }

    public function testA204HasNeitherBodyNorContentType(): void
    {
        $response = $this->responder()->respond($this->typedResponse(204, [], ['X-Deleted' => 'yes']));

        $this->assertSame(204, $response->getStatusCode());
        $this->assertSame('', (string)$response->getBody());
        $this->assertFalse($response->hasHeader('Content-Type'));
        $this->assertSame('yes', $response->getHeaderLine('X-Deleted'));
    }

    public function testDateTimeValuesAtTheTopLevelAreSerializedAsRfc3339WithTheirOwnOffset(): void
    {
        $body = [
            'immutable' => new \DateTimeImmutable('2026-11-01T10:00:00Z'),
            'mutable' => new \DateTime('2026-11-01T11:00:00', new \DateTimeZone('Europe/Berlin')),
            'subclass' => new ResponderTestDateTime('2026-11-01T05:00:00-05:00'),
        ];

        $response = $this->responder()->respond($this->typedResponse(200, $body, []));

        $this->assertSame(
            '{"immutable":"2026-11-01T10:00:00+00:00","mutable":"2026-11-01T11:00:00+01:00",'
            . '"subclass":"2026-11-01T05:00:00-05:00"}',
            (string)$response->getBody()
        );
    }

    public function testNestedDateTimeValuesAreSerializedAsRfc3339(): void
    {
        $body = [
            'data' => [
                ['uuid' => 'a', 'paid_at' => new \DateTimeImmutable('2026-11-01T10:00:00Z')],
                ['uuid' => 'b', 'history' => ['created_at' => new \DateTime('2026-07-01T12:00:00+02:00')]],
            ],
        ];

        $response = $this->responder()->respond($this->typedResponse(200, $body, []));

        $this->assertSame(
            '{"data":[{"uuid":"a","paid_at":"2026-11-01T10:00:00+00:00"},'
            . '{"uuid":"b","history":{"created_at":"2026-07-01T12:00:00+02:00"}}]}',
            (string)$response->getBody()
        );
    }

    public function testADateThatIsAlreadyAStringIsLeftUnchanged(): void
    {
        $body = ['due_date' => '2026-11-01', 'paid_at' => '2026-11-01T10:00:00.123456Z'];

        $response = $this->responder()->respond($this->typedResponse(200, $body, []));

        $this->assertSame('{"due_date":"2026-11-01","paid_at":"2026-11-01T10:00:00.123456Z"}', (string)$response->getBody());
    }

    /**
     * @return \Iterator<string, array{string, string}>
     */
    public static function dstInstants(): \Iterator
    {
        yield 'summer time' => ['2026-07-01T10:00:00Z', '2026-07-01T12:00:00+02:00'];
        yield 'winter time' => ['2026-01-15T10:00:00Z', '2026-01-15T11:00:00+01:00'];
        yield 'repeated hour, first pass' => ['2026-10-25T00:30:00Z', '2026-10-25T02:30:00+02:00'];
        yield 'repeated hour, second pass' => ['2026-10-25T01:30:00Z', '2026-10-25T02:30:00+01:00'];
    }

    #[DataProvider('dstInstants')]
    public function testADateTimeIsSerializedWithTheOffsetValidAtThatInstant(string $utc, string $expected): void
    {
        $value = new \DateTimeImmutable($utc)->setTimezone(new \DateTimeZone('Europe/Berlin'));

        $response = $this->responder()->respond($this->typedResponse(200, ['at' => $value], []));

        $this->assertSame(\sprintf('{"at":"%s"}', $expected), (string)$response->getBody());
    }

    private function responder(): Responder
    {
        $factory = new Psr17Factory();

        return new Responder($factory, $factory);
    }

    /**
     * @param array<string, mixed>                     $body
     * @param array<string, string|bool|float|int>     $headers
     */
    private function typedResponse(int $statusCode, array $body, array $headers): AbstractApivalkResponse
    {
        $response = new class($body) extends AbstractApivalkResponse {
            public static int $statusCode = 200;

            /** @param array<string, mixed> $body */
            public function __construct(private readonly array $body)
            {
            }

            public static function getDocumentation(): ApivalkResponseDocumentation
            {
                return new ApivalkResponseDocumentation();
            }

            public static function getStatusCode(): int
            {
                return self::$statusCode;
            }

            /** @return array<string, mixed> */
            public function toArray(): array
            {
                return $this->body;
            }
        };
        $response::$statusCode = $statusCode;
        $response->setHeaders($headers);

        return $response;
    }
}

final class ResponderTestDateTime extends \DateTimeImmutable
{
}
