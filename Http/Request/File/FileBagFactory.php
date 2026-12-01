<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Request\File;

use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;

final class FileBagFactory
{
    public static function create(ServerRequestInterface $serverRequest): FileBag
    {
        $requestFileBag = new FileBag();

        foreach ($serverRequest->getUploadedFiles() as $fieldName => $uploaded) {
            $uploadedFiles = self::filesOfField($uploaded);
            $holdsSeveralFiles = \count($uploadedFiles) > 1;

            foreach ($uploadedFiles as $index => $uploadedFile) {
                // A single field carrying several files needs distinct keys, mirroring the HTML array notation.
                $key = $holdsSeveralFiles ? \sprintf('%s[%d]', $fieldName, $index) : (string)$fieldName;

                $requestFileBag->set(new File($uploadedFile, (string)$fieldName), $key);
            }
        }

        return $requestFileBag;
    }

    /**
     * One field holds one file, or a list of them with the `field[]` notation. Deeper nesting is not supported.
     *
     * @return list<UploadedFileInterface>
     */
    private static function filesOfField(mixed $uploaded): array
    {
        if ($uploaded instanceof UploadedFileInterface) {
            return [$uploaded];
        }

        if (!\is_array($uploaded)) {
            return [];
        }

        return array_values(array_filter(
            $uploaded,
            static fn(mixed $item): bool => $item instanceof UploadedFileInterface
        ));
    }
}
