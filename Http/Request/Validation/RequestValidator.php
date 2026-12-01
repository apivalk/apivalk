<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Request\Validation;

use apivalk\apivalk\Documentation\Property\AbstractProperty;
use apivalk\apivalk\Documentation\Property\FileProperty;
use apivalk\apivalk\Documentation\Property\Validator\FileValidator;
use apivalk\apivalk\Documentation\Property\Validator\ValidationErrorEnum;
use apivalk\apivalk\Documentation\Property\Validator\ValidatorResult;
use apivalk\apivalk\Documentation\Response\ValidationErrorObject;
use apivalk\apivalk\Http\i18n\Locale;
use apivalk\apivalk\Http\i18n\ValidationMessageTranslatorInterface;
use apivalk\apivalk\Http\Request\ApivalkRequestInterface;
use apivalk\apivalk\Http\Request\File\File;
use apivalk\apivalk\Http\Request\File\FileBag;
use apivalk\apivalk\Http\Request\Parameter\Parameter;
use apivalk\apivalk\Http\Request\Parameter\ParameterBag;
use apivalk\apivalk\Router\Route\Sort\SortBag;

/**
 * Checks a populated request against its runtime documentation: the properties of every bag, files, filters
 * and sort fields. It keeps nothing between calls, so one instance serves every request of a worker.
 */
final readonly class RequestValidator
{
    private FilterValidator $filterValidator;

    public function __construct(private ?ValidationMessageTranslatorInterface $translator = null)
    {
        $this->filterValidator = new FilterValidator();
    }

    /** @return list<ValidationErrorObject> empty when the request is valid */
    #[\NoDiscard]
    public function validate(ApivalkRequestInterface $request): array
    {
        $documentation = $request->getRuntimeDocumentation();

        $violations = [
            ...$this->validateProperties($documentation->getBodyProperties(), $request->body()),
            ...$this->validateProperties($documentation->getQueryProperties(), $request->query()),
            ...$this->validateProperties($documentation->getPathProperties(), $request->path()),
            ...$this->validateFiles($documentation->getFileProperties(), $request->file()),
            ...$this->filterValidator->validate($request->filtering()),
            ...$this->validateSortings($request->sorting(), $documentation->getAvailableSortFields()),
        ];

        if ($violations === []) {
            return [];
        }

        $locale = $this->translator instanceof ValidationMessageTranslatorInterface ? $request->getLocale() : null;

        return array_map(
            fn(ValidationViolation $violation): ValidationErrorObject => $this->toError($violation, $locale),
            $violations
        );
    }

    /**
     * @param array<string, AbstractProperty> $properties
     *
     * @return list<ValidationViolation>
     */
    private function validateProperties(array $properties, ParameterBag $parameterBag): array
    {
        $violations = [];

        foreach ($properties as $property) {
            $parameter = $parameterBag->get($property->getPropertyName());

            if (!$parameter instanceof Parameter) {
                if ($property->isRequired()) {
                    $violations[] = $this->requiredViolation($property->getPropertyName());
                }

                continue;
            }

            foreach ($property->getValidators() as $validator) {
                $result = $validator->validate($parameter);

                if (!$result->isSuccess()) {
                    $violations[] = new ValidationViolation($property->getPropertyName(), $result);
                }
            }
        }

        return $violations;
    }

    /**
     * @param array<string, FileProperty> $fileProperties
     *
     * @return list<ValidationViolation>
     */
    private function validateFiles(array $fileProperties, FileBag $fileBag): array
    {
        $violations = [];

        foreach ($fileProperties as $property) {
            $file = $fileBag->get($property->getPropertyName());

            if (!$file instanceof File) {
                if ($property->isRequired()) {
                    $violations[] = $this->requiredViolation($property->getPropertyName());
                }

                continue;
            }

            $result = new FileValidator($property)->validate($file);

            if (!$result->isSuccess()) {
                $violations[] = new ValidationViolation($property->getPropertyName(), $result);
            }
        }

        return $violations;
    }

    /**
     * @param string[] $availableSortFields
     *
     * @return list<ValidationViolation>
     */
    private function validateSortings(SortBag $sortBag, array $availableSortFields): array
    {
        // A route without sortings allows no sort field, so every requested one is reported.
        $violations = [];

        foreach ($sortBag as $sort) {
            if (!\in_array($sort->getField(), $availableSortFields, true)) {
                $violations[] = new ValidationViolation(
                    \sprintf('order_by[%s]', $sort->getField()),
                    new ValidatorResult(false, ValidationErrorEnum::SortFieldIsNotAllowed)
                );
            }
        }

        return $violations;
    }

    private function requiredViolation(string $parameter): ValidationViolation
    {
        return new ValidationViolation($parameter, new ValidatorResult(false, ValidationErrorEnum::FieldIsRequired));
    }

    private function toError(ValidationViolation $violation, ?Locale $locale): ValidationErrorObject
    {
        $errorKey = $violation->result->getErrorKey();

        if (
            !$this->translator instanceof ValidationMessageTranslatorInterface
            || !$locale instanceof Locale
            || $errorKey === null
        ) {
            return ValidationErrorObject::createByValidatorResult($violation->parameter, $violation->result);
        }

        return ValidationErrorObject::create(
            $violation->parameter,
            $this->translator->translate($violation->result, $locale),
            $errorKey
        );
    }
}
