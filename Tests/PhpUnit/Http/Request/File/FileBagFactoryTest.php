<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Request\File;

use apivalk\apivalk\Http\Request\File\File;
use Nyholm\Psr7\ServerRequest;
use Nyholm\Psr7\Stream;
use Nyholm\Psr7\UploadedFile;
use PHPUnit\Framework\TestCase;
use apivalk\apivalk\Http\Request\File\FileBagFactory;

final class FileBagFactoryTest extends TestCase
{
    public function testCreateEmpty(): void
    {
        $this->assertCount(0, FileBagFactory::create(new ServerRequest('POST', '/')));
    }

    public function testCreateWithFiles(): void
    {
        $bag = FileBagFactory::create($this->requestWithAvatarAndTwoDocuments());

        $this->assertCount(3, $bag);
        $this->assertTrue($bag->has('avatar'));
        // A field carrying several files is disambiguated by index.
        $this->assertTrue($bag->has('documents[0]'));
        $this->assertTrue($bag->has('documents[1]'));
    }

    public function testCreateKeepsTheFormFieldNameOnEveryFile(): void
    {
        $bag = FileBagFactory::create($this->requestWithAvatarAndTwoDocuments());

        $avatar = $bag->get('avatar');
        $this->assertInstanceOf(File::class, $avatar);
        $this->assertSame('avatar', $avatar->getFieldName());
        $this->assertSame('avatar.png', $avatar->getName());

        $document = $bag->get('documents[1]');
        $this->assertInstanceOf(File::class, $document);
        $this->assertSame('documents', $document->getFieldName());
        $this->assertSame('doc2.pdf', $document->getName());
    }

    public function testAListWithOneFileKeepsThePlainFieldName(): void
    {
        $bag = FileBagFactory::create(
            new ServerRequest('POST', '/')->withUploadedFiles(['documents' => [$this->uploadedFile('doc1.pdf')]])
        );

        $this->assertTrue($bag->has('documents'));
    }

    public function testDeeperNestingIsIgnored(): void
    {
        $bag = FileBagFactory::create(
            new ServerRequest('POST', '/')->withUploadedFiles(['documents' => [['a' => $this->uploadedFile('doc1.pdf')]]])
        );

        $this->assertCount(0, $bag);
    }

    private function requestWithAvatarAndTwoDocuments(): ServerRequest
    {
        return new ServerRequest('POST', '/')->withUploadedFiles([
            'avatar' => $this->uploadedFile('avatar.png'),
            'documents' => [$this->uploadedFile('doc1.pdf'), $this->uploadedFile('doc2.pdf')],
        ]);
    }

    private function uploadedFile(string $clientFilename): UploadedFile
    {
        return new UploadedFile(Stream::create('x'), 1, UPLOAD_ERR_OK, $clientFilename, 'application/octet-stream');
    }
}
