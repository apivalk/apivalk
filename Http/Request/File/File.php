<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Request\File;

use Psr\Http\Message\UploadedFileInterface;

/**
 * One uploaded file. It wraps the PSR-7 UploadedFileInterface, which a runtime without temporary files
 * (RoadRunner, Swoole) provides as well, so there is no temporary path: store a file with moveTo().
 */
class File
{
    public function __construct(
        private readonly UploadedFileInterface $uploadedFile,
        /** @var string|null - Name of the form field the file was uploaded with */
        private readonly ?string $fieldName = null
    ) {
    }

    /** The file name the client sent, empty when it sent none. */
    public function getName(): string
    {
        return $this->uploadedFile->getClientFilename() ?? '';
    }

    /** The media type the client claims, empty when it sent none. See getDetectedMediaType(). */
    public function getType(): string
    {
        return $this->uploadedFile->getClientMediaType() ?? '';
    }

    /** @see UPLOAD_ERR_ int PHP upload error constants */
    public function getError(): int
    {
        return $this->uploadedFile->getError();
    }

    public function getSize(): int
    {
        return $this->uploadedFile->getSize() ?? 0;
    }

    public function isValid(): bool
    {
        return $this->getError() === UPLOAD_ERR_OK;
    }

    /** Is null when the file was not created from an uploaded form field. */
    public function getFieldName(): ?string
    {
        return $this->fieldName;
    }

    public function getUploadedFile(): UploadedFileInterface
    {
        return $this->uploadedFile;
    }

    /**
     * The type reported by getType() is supplied by the client and must not be trusted, so the media type is
     * detected from the file contents instead. Returns null when detection is unavailable or fails.
     */
    public function getDetectedMediaType(): ?string
    {
        if (!$this->isValid() || !\function_exists('finfo_open')) {
            return null;
        }

        $fileInfo = finfo_open(FILEINFO_MIME_TYPE);

        if ($fileInfo === false) {
            return null;
        }

        $stream = $this->uploadedFile->getStream();
        $path = $stream->getMetadata('uri');

        // A file on disk is detected by path, so a large upload is not read into memory for this.
        $mediaType = \is_string($path) && is_file($path)
            ? finfo_file($fileInfo, $path)
            : finfo_buffer($fileInfo, (string)$stream);

        return $mediaType === false ? null : $mediaType;
    }

    /**
     * @throws \RuntimeException
     */
    public function getContents(): string
    {
        if (!$this->isValid()) {
            throw new \RuntimeException(
                \sprintf('Upload of file "%s" failed with error code %d', $this->getName(), $this->getError())
            );
        }

        return (string)$this->uploadedFile->getStream();
    }

    /**
     * Stores the file at $targetPath. Replaces move_uploaded_file($file->getTmpName(), ...) from apivalk 3.
     *
     * @throws \RuntimeException
     */
    public function moveTo(string $targetPath): void
    {
        $this->uploadedFile->moveTo($targetPath);
    }
}
