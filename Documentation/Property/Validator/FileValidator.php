<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Property\Validator;

use apivalk\apivalk\Documentation\Property\FileProperty;
use apivalk\apivalk\Http\Request\File\File;

/**
 * Validates an uploaded file against its FileProperty. It deliberately does not extend AbstractValidator: that
 * contract validates a Parameter, while an upload is a File living in the request's file bag. The result type is
 * shared, so file errors surface exactly like every other validation error.
 *
 * @see \apivalk\apivalk\Http\Request\Validation\RequestValidator
 */
final readonly class FileValidator
{
    public function __construct(private FileProperty $property)
    {
    }

    public function getProperty(): FileProperty
    {
        return $this->property;
    }

    #[\NoDiscard]
    public function validate(File $file): ValidatorResult
    {
        if (!$file->isValid()) {
            // PHP reports its own size limits as upload errors, which are a size problem rather than a failure.
            if ($file->getError() === UPLOAD_ERR_INI_SIZE || $file->getError() === UPLOAD_ERR_FORM_SIZE) {
                return new ValidatorResult(false, ValidationErrorEnum::FileIsLargerThanMaxSize);
            }

            return new ValidatorResult(false, ValidationErrorEnum::FileUploadFailed);
        }

        $maxSizeInBytes = $this->property->getMaxSizeInBytes();

        if ($maxSizeInBytes !== null && $file->getSize() > $maxSizeInBytes) {
            return new ValidatorResult(false, ValidationErrorEnum::FileIsLargerThanMaxSize);
        }

        $allowedMediaTypes = $this->property->getAllowedMediaTypes();

        if (\count($allowedMediaTypes) > 0
            && !\in_array((string)$file->getDetectedMediaType(), $allowedMediaTypes, true)) {
            return new ValidatorResult(false, ValidationErrorEnum::FileMediaTypeIsNotAllowed);
        }

        return new ValidatorResult(true);
    }
}
