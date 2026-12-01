<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Request\File;

use Nyholm\Psr7\Stream;
use Nyholm\Psr7\UploadedFile;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\UploadedFileInterface;
use apivalk\apivalk\Http\Request\File\File;

final class FileTest extends TestCase
{
    /** @var string[] */
    private array $tmpFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tmpFiles as $tmpFile) {
            if (file_exists($tmpFile)) {
                unlink($tmpFile);
            }
        }

        $this->tmpFiles = [];
    }

    public function testGetters(): void
    {
        $uploadedFile = new UploadedFile(Stream::create('x'), 1024, UPLOAD_ERR_OK, 'name.txt', 'text/plain');
        $file = new File($uploadedFile);

        $this->assertSame('name.txt', $file->getName());
        $this->assertSame('text/plain', $file->getType());
        $this->assertSame(UPLOAD_ERR_OK, $file->getError());
        $this->assertSame(1024, $file->getSize());
        $this->assertTrue($file->isValid());
        $this->assertNull($file->getFieldName());
        $this->assertSame($uploadedFile, $file->getUploadedFile());
    }

    public function testMissingClientValuesBecomeEmptyStringsAndZero(): void
    {
        // The PSR-7 interface allows null for all three, nyholm never returns it, other implementations do.
        $uploadedFile = $this->createStub(UploadedFileInterface::class);
        $uploadedFile->method('getClientFilename')->willReturn(null);
        $uploadedFile->method('getClientMediaType')->willReturn(null);
        $uploadedFile->method('getSize')->willReturn(null);
        $file = new File($uploadedFile);

        $this->assertSame('', $file->getName());
        $this->assertSame('', $file->getType());
        $this->assertSame(0, $file->getSize());
    }

    public function testInvalid(): void
    {
        $file = new File(new UploadedFile('/tmp/php123', 0, UPLOAD_ERR_INI_SIZE, 'name.txt', 'text/plain'));

        $this->assertFalse($file->isValid());
        $this->assertSame(UPLOAD_ERR_INI_SIZE, $file->getError());
    }

    public function testFieldName(): void
    {
        $file = new File(new UploadedFile(Stream::create('x'), 1, UPLOAD_ERR_OK, 'avatar.png', 'image/png'), 'avatar');

        $this->assertSame('avatar', $file->getFieldName());
    }

    public function testGetContentsReturnsTheUploadedBytes(): void
    {
        $file = $this->uploadedFromDisk('%PDF-1.7 contents', 'application/pdf');

        $this->assertSame('%PDF-1.7 contents', $file->getContents());
    }

    public function testGetContentsThrowsForAFailedUpload(): void
    {
        $file = new File(new UploadedFile('/tmp/php123', 0, UPLOAD_ERR_INI_SIZE, 'invoice.pdf', 'application/pdf'));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageIsOrContains('Upload of file "invoice.pdf" failed with error code 1');

        $file->getContents();
    }

    public function testMoveToStoresTheFile(): void
    {
        $file = $this->uploadedFromDisk('%PDF-1.7 contents', 'application/pdf');
        $target = sys_get_temp_dir() . '/apivalk-file-test-moved-' . uniqid();
        $this->tmpFiles[] = $target;

        $file->moveTo($target);

        $this->assertSame('%PDF-1.7 contents', file_get_contents($target));
    }

    public function testGetDetectedMediaTypeIgnoresTheClientSuppliedType(): void
    {
        $file = $this->uploadedFromDisk('%PDF-1.7 contents', 'text/plain');

        $this->assertSame('application/pdf', $file->getDetectedMediaType());
    }

    public function testGetDetectedMediaTypeOfAnUploadThatIsNotOnDisk(): void
    {
        $file = new File(new UploadedFile(Stream::create('%PDF-1.7 contents'), 17, UPLOAD_ERR_OK, 'invoice.pdf', 'text/plain'));

        $this->assertSame('application/pdf', $file->getDetectedMediaType());
    }

    public function testGetDetectedMediaTypeIsNullForAFailedUpload(): void
    {
        $file = new File(new UploadedFile('/tmp/php123', 0, UPLOAD_ERR_NO_FILE, 'invoice.pdf', 'application/pdf'));

        $this->assertNull($file->getDetectedMediaType());
    }

    private function uploadedFromDisk(string $contents, string $clientType): File
    {
        $tmpFile = (string)tempnam(sys_get_temp_dir(), 'apivalk-file-test');
        file_put_contents($tmpFile, $contents);
        $this->tmpFiles[] = $tmpFile;

        return new File(new UploadedFile($tmpFile, \strlen($contents), UPLOAD_ERR_OK, 'invoice.pdf', $clientType), 'file');
    }
}
