<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Request;

use apivalk\apivalk\Http\Request\GlobalServerRequestFactory;
use PHPUnit\Framework\Attributes\BackupGlobals;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\UploadedFileInterface;

#[BackupGlobals(true)]
final class GlobalServerRequestFactoryTest extends TestCase
{
    protected function setUp(): void
    {
        $_SERVER = [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/v1/pets?limit=5',
            'QUERY_STRING' => 'limit=5',
            'HTTP_HOST' => 'api.example.com',
        ];
        $_GET = ['limit' => '5'];
        $_POST = [];
        $_FILES = [];
        $_COOKIE = [];
    }

    public function testMethodPathAndQueryComeFromTheServerEntries(): void
    {
        $request = GlobalServerRequestFactory::create();

        $this->assertSame('GET', $request->getMethod());
        $this->assertSame('/v1/pets', $request->getUri()->getPath());
        $this->assertSame(['limit' => '5'], $request->getQueryParams());
    }

    public function testAMissingRequestMethodMeansGet(): void
    {
        unset($_SERVER['REQUEST_METHOD']);

        $this->assertSame('GET', GlobalServerRequestFactory::create()->getMethod());
    }

    public function testFormFieldsArriveForEveryMethodNotOnlyPost(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'PUT';
        $_POST = ['name' => 'Rex'];

        $this->assertSame(['name' => 'Rex'], GlobalServerRequestFactory::create()->getParsedBody());
    }

    public function testUploadedFilesAreNormalised(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_FILES = ['avatar' => [
            'name' => 'rex.png',
            'type' => 'image/png',
            'tmp_name' => '/tmp/php-upload-rex',
            'error' => UPLOAD_ERR_OK,
            'size' => 3,
        ]];

        $avatar = GlobalServerRequestFactory::create()->getUploadedFiles()['avatar'];

        $this->assertInstanceOf(UploadedFileInterface::class, $avatar);
        $this->assertSame('rex.png', $avatar->getClientFilename());
    }

    public function testTheHostHeaderHasTheOneValueTheClientSent(): void
    {
        $_SERVER['HTTP_HOST'] = 'api.example.com:8443';

        $this->assertSame(['api.example.com:8443'], GlobalServerRequestFactory::create()->getHeader('Host'));
    }

    public function testHeadersWithTheValueZeroOrEmptyAreKept(): void
    {
        $_SERVER['HTTP_X_DRY_RUN'] = '0';
        $_SERVER['HTTP_X_TRACE'] = '';

        $request = GlobalServerRequestFactory::create();

        $this->assertSame(['0'], $request->getHeader('X-Dry-Run'));
        $this->assertTrue($request->hasHeader('X-Trace'));
    }

    public function testContentHeadersArriveWithoutTheHttpPrefix(): void
    {
        $_SERVER['CONTENT_TYPE'] = 'application/json';
        $_SERVER['CONTENT_LENGTH'] = '17';

        $request = GlobalServerRequestFactory::create();

        $this->assertSame('application/json', $request->getHeaderLine('Content-Type'));
        $this->assertSame('17', $request->getHeaderLine('Content-Length'));
    }

    public function testAnAuthorizationHeaderApacheRewroteIsRead(): void
    {
        $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] = 'Bearer token-from-rewrite';

        $authorization = GlobalServerRequestFactory::create()->getHeaderLine('Authorization');

        $this->assertSame('Bearer token-from-rewrite', $authorization);
    }

    public function testTheRealAuthorizationHeaderWinsOverTheRewrittenOne(): void
    {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer real';
        $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] = 'Bearer stale';

        $this->assertSame('Bearer real', GlobalServerRequestFactory::create()->getHeaderLine('Authorization'));
    }

    public function testAnAbsoluteFormRequestTargetIsRoutedByItsPath(): void
    {
        $_SERVER['REQUEST_URI'] = 'http://api.example.com/v1/pets?limit=5';

        $request = GlobalServerRequestFactory::create();

        $this->assertSame('/v1/pets', $request->getUri()->getPath());
        $this->assertSame('limit=5', $request->getUri()->getQuery());
    }

    public function testAHostPortNyholmCannotRepresentThrows(): void
    {
        $_SERVER['HTTP_HOST'] = 'example.com:99999';

        $this->expectException(\InvalidArgumentException::class);

        (void)GlobalServerRequestFactory::create();
    }

    #[RunInSeparateProcess]
    public function testTheRawBodyComesFromPhpInput(): void
    {
        stream_wrapper_unregister('php');
        stream_wrapper_register('php', PhpInputStub::class);
        PhpInputStub::$body = '{"name":"Rex"}';

        try {
            $body = (string)GlobalServerRequestFactory::create()->getBody();
        } finally {
            stream_wrapper_restore('php');
        }

        $this->assertSame('{"name":"Rex"}', $body);
    }
}

/** Serves php://input from a string; the real one is empty in the CLI. */
final class PhpInputStub
{
    public static string $body = '';

    /** @var resource|null set by PHP for stream wrappers */
    public $context;

    private int $position = 0;

    public function stream_open(string $path): bool
    {
        $this->position = 0;

        return $path === 'php://input';
    }

    public function stream_read(int $count): string
    {
        $chunk = substr(self::$body, $this->position, $count);
        $this->position += \strlen($chunk);

        return $chunk;
    }

    public function stream_eof(): bool
    {
        return $this->position >= \strlen(self::$body);
    }

    public function stream_tell(): int
    {
        return $this->position;
    }

    public function stream_seek(int $offset): bool
    {
        $this->position = $offset;

        return true;
    }

    /** @return array<string, int> */
    public function stream_stat(): array
    {
        return ['size' => \strlen(self::$body)];
    }
}
