<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Request\Parameter;

use apivalk\apivalk\Documentation\Property\AbstractObjectProperty;
use apivalk\apivalk\Router\Route\Filter\FilterInterface;
use apivalk\apivalk\Documentation\Property\AbstractProperty;
use apivalk\apivalk\Documentation\Property\ArrayProperty;
use apivalk\apivalk\Documentation\Property\DateTimeProperty;
use apivalk\apivalk\Documentation\Property\SimpleArrayItemTypeEnum;
use apivalk\apivalk\Documentation\Property\SimpleArrayProperty;
use apivalk\apivalk\Router\Route\Route;
use Psr\Http\Message\ServerRequestInterface;

final class ParameterBagFactory
{
    /**
     * Keys keep the form apivalk 3 read from $_SERVER, upper case with underscores (X-Api-Key becomes X_API_KEY),
     * so $request->header()->X_API_KEY works. A header sent several times is joined with ", ".
     */
    public static function createHeaderBag(ServerRequestInterface $serverRequest): ParameterBag
    {
        $headerBag = new ParameterBag();

        foreach ($serverRequest->getHeaders() as $name => $values) {
            $value = implode(', ', $values);
            $headerBag->set(new Parameter(strtoupper(str_replace('-', '_', $name)), $value, $value));
        }

        return $headerBag;
    }

    /**
     * @param AbstractProperty[]      $queryProperties
     * @param array<array-key, mixed> $queryParams
     */
    public static function createQueryBag(
        Route $route,
        array $queryProperties,
        array $queryParams,
        ?\DateTimeZone $dateTimeTimezone = null,
    ): ParameterBag {
        $queryBag = new ParameterBag();

        foreach ($queryParams as $key => $value) {
            if ($value === null) {
                continue;
            }

            if (\is_array($value) && self::isFilterField($route, (string)$key)) {
                // Bracket notation (`field[gte]=…`). FilteringPopulationStrategy owns it,
                // and the scalar cast below has no meaning for it.
                continue;
            }

            if (isset($queryProperties[$key])) {
                $queryBag->set(
                    new Parameter(
                        $key,
                        self::typeCastValueByProperty($value, $queryProperties[$key], $dateTimeTimezone),
                        $value
                    )
                );

                continue;
            }

            foreach ($route->getFilters() as $filter) {
                if ($filter->getField() === $key) {
                    $queryBag->set(
                        new Parameter(
                            $key,
                            self::typeCastValueByProperty($value, $filter->getProperty(), $dateTimeTimezone),
                            $value
                        )
                    );

                    continue 2;
                }
            }
        }

        return $queryBag;
    }

    private static function isFilterField(Route $route, string $key): bool
    {
        return array_any($route->getFilters(), fn(FilterInterface $filter): bool => $filter->getField() === $key);
    }

    /**
     * @param AbstractProperty[] $pathProperties
     */
    public static function createPathBag(Route $route, array $pathProperties, string $requestPath): ParameterBag
    {
        $pathBag = new ParameterBag();

        preg_match_all('/\{([a-zA-Z0-9_]+)\}/', $route->getUrl(), $keyMatches);
        $parameterNames = $keyMatches[1];

        $url = $route->getUrl();
        $escapedUrl = preg_replace_callback(
            '/(\{[a-zA-Z0-9_]+\})|([^{]+)/',
            static function ($matches): string {
                if (!empty($matches[1])) {
                    return '([a-zA-Z0-9-_\.]+)';
                }

                return preg_quote($matches[2], '#');
            },
            $url
        );
        $regexPattern = '#^' . $escapedUrl . '$#';

        $result = [];
        if (preg_match($regexPattern, $requestPath, $parameterValues)) {
            array_shift($parameterValues);

            if (\count($parameterNames) === \count($parameterValues)) {
                $result = array_combine($parameterNames, $parameterValues);
            }
        }

        foreach ($result as $parameterName => $parameterValue) {
            if (!isset($pathProperties[$parameterName])) {
                continue;
            }

            $pathBag->set(
                new Parameter(
                    $parameterName,
                    self::typeCastValueByProperty($parameterValue, $pathProperties[$parameterName]),
                    $parameterValue
                )
            );
        }

        return $pathBag;
    }

    /**
     * The body is JSON-decoded whatever Content-Type says, and parsed form fields win key by key, as in
     * apivalk 3. A body that is not JSON contributes nothing.
     *
     * @return array<array-key, mixed>
     */
    #[\NoDiscard]
    public static function readBodyValues(ServerRequestInterface $serverRequest): array
    {
        $bodyValues = [];

        $body = $serverRequest->getBody();
        $bodyJsonData = json_decode((string)$body, true);

        // Reading leaves the stream at its end; middleware that read it with getContents() need it at the start.
        if ($body->isSeekable()) {
            $body->rewind();
        }

        if (\is_array($bodyJsonData)) {
            foreach ($bodyJsonData as $key => $value) {
                $bodyValues[$key] = $value;
            }
        }

        $parsedBody = $serverRequest->getParsedBody();
        if (\is_array($parsedBody)) {
            foreach ($parsedBody as $key => $value) {
                $bodyValues[$key] = $value;
            }
        }

        return $bodyValues;
    }

    /**
     * @param AbstractProperty[]      $bodyProperties
     * @param array<array-key, mixed> $inputValues
     */
    public static function createBodyBag(
        array $bodyProperties,
        array $inputValues,
        ?\DateTimeZone $dateTimeTimezone = null,
    ): ParameterBag {
        $inputBag = new ParameterBag();

        foreach ($bodyProperties as $inputProperty) {
            $value = $inputValues[$inputProperty->getPropertyName()] ?? null;

            if ($value === null) {
                continue;
            }

            $inputBag->set(
                new Parameter(
                    $inputProperty->getPropertyName(),
                    self::typeCastValueByProperty($value, $inputProperty, $dateTimeTimezone),
                    $value
                )
            );
        }

        return $inputBag;
    }

    /**
     * ToDo: Refactor this, move this to a class. Something like PropertyTypeCaster or so
     *
     * @param \DateTimeZone|null $dateTimeTimezone converts a DateTimeProperty value to this timezone, null keeps
     *                                             the offset the value was sent with
     *
     * @return bool|float|int|\DateTimeImmutable|array<mixed>|string|null
     */
    public static function typeCastValueByProperty(
        mixed $value,
        AbstractProperty $property,
        ?\DateTimeZone $dateTimeTimezone = null,
    ): bool|float|int|\DateTimeImmutable|array|string|null {
        if (($property instanceof ArrayProperty)
            && \is_string($value)) {
            $value = json_decode($value, true);
        }

        if ($property instanceof SimpleArrayProperty) {
            if (\is_string($value)) {
                $value = json_decode($value, true);
            }

            if (!\is_array($value)) {
                return null;
            }

            $itemType = $property->getItemType();

            return array_map(
                static function ($item) use ($itemType) {
                    if (!\is_scalar($item)) {
                        return $item;
                    }

                    return match ($itemType) {
                        SimpleArrayItemTypeEnum::Int => (int)$item,
                        SimpleArrayItemTypeEnum::Number => (float)$item,
                        SimpleArrayItemTypeEnum::Bool => filter_var(
                            $item,
                            FILTER_VALIDATE_BOOLEAN,
                            FILTER_NULL_ON_FAILURE
                        ),
                        SimpleArrayItemTypeEnum::String => (string)$item,
                    };
                },
                $value
            );
        }

        // An object property reports its own class as PHP type; its value arrives like any object.
        $phpType = $property instanceof AbstractObjectProperty ? 'object' : $property->getPhpType();

        switch ($phpType) {
            case 'string':
                // An array or object would raise "Array to string conversion"; null lets the validator answer 422.
                return \is_scalar($value) ? (string)$value : null;
            case 'int':
                return (int)$value;
            case 'float':
                return (float)$value;
            case 'bool':
                // (bool)'false' is true, so a plain cast turns every non-empty string into
                // true and leaves the boolean validators nothing to reject. Unparseable input
                // becomes null instead, which is what they answer 422 for.
                return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            case 'object':
            case 'array':
                if (\is_array($value)) {
                    return $value;
                }

                if (\is_string($value)) {
                    return json_decode($value, true);
                }

                return null;
            case '\DateTimeImmutable':
                if (!\is_string($value)) {
                    return null;
                }

                try {
                    $dateTime = new \DateTimeImmutable($value);
                } catch (\Exception) {
                    return null;
                }

                // A DateProperty is a calendar day; converting its midnight would move it to another day.
                if ($dateTimeTimezone instanceof \DateTimeZone && $property instanceof DateTimeProperty) {
                    return $dateTime->setTimezone($dateTimeTimezone);
                }

                return $dateTime;
            default:
                return null;
        }
    }
}
