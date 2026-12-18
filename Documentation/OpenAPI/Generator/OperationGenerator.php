<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Generator;

use apivalk\apivalk\Documentation\Property\IntegerFormatEnum;
use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Security\RouteAuthorization;
use apivalk\apivalk\Router\RateLimit\RateLimitInterface;
use apivalk\apivalk\Documentation\ApivalkRequestDocumentation;
use apivalk\apivalk\Documentation\ApivalkResponseDocumentation;
use apivalk\apivalk\Documentation\OpenAPI\Object\HeaderObject;
use apivalk\apivalk\Documentation\OpenAPI\Object\OperationObject;
use apivalk\apivalk\Documentation\OpenAPI\Object\MediaTypeObject;
use apivalk\apivalk\Documentation\OpenAPI\Object\RequestBodyObject;
use apivalk\apivalk\Documentation\OpenAPI\Object\SchemaObject;
use apivalk\apivalk\Documentation\OpenAPI\Object\ParameterObject;
use apivalk\apivalk\Documentation\Property\AbstractProperty;
use apivalk\apivalk\Documentation\Property\IntegerProperty;
use apivalk\apivalk\Documentation\Property\StringProperty;
use apivalk\apivalk\Http\Response\AbstractApivalkResponse;
use apivalk\apivalk\Http\Response\BadValidationApivalkResponse;
use apivalk\apivalk\Http\Response\ForbiddenApivalkResponse;
use apivalk\apivalk\Http\Response\MethodNotAllowedApivalkResponse;
use apivalk\apivalk\Http\Response\NotFoundApivalkResponse;
use apivalk\apivalk\Http\Response\TooManyRequestsApivalkResponse;
use apivalk\apivalk\Http\Response\UnauthorizedApivalkResponse;
use apivalk\apivalk\Router\Route\Pagination\Pagination;
use apivalk\apivalk\Router\Route\Pagination\PaginationTypeEnum;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Router\Route\Sort\Sort;

class OperationGenerator
{
    public function __construct(
        private readonly bool $documentLocaleHeaders = true,
        private readonly bool $flatFilters = false
    ) {
    }

    /**
     * @param array<int, class-string<AbstractApivalkResponse>> $responseClasses
     */
    public function generate(
        Route $route,
        ApivalkRequestDocumentation $requestDocumentation,
        array $responseClasses,
        bool $asQueryOperation = false
    ): OperationObject {
        $responseHeaders = $this->getResponseHeaders($route);

        $responseDocumentations = [];

        foreach ($responseClasses as $responseClass) {
            $responseDocumentations[] = [
                'statusCode' => $responseClass::getStatusCode(),
                'documentation' => $responseClass::getDocumentation(),
            ];
        }

        return $this->generateOperation(
            $route,
            $requestDocumentation,
            $responseDocumentations,
            $responseHeaders,
            $asQueryOperation
        );
    }

    /**
     * Generate an operation using pre-built response documentation.
     *
     * @param array<int, array{statusCode: int, documentation: ApivalkResponseDocumentation}> $responseDocumentations
     */
    public function generateFromDocumentation(
        Route $route,
        ApivalkRequestDocumentation $requestDocumentation,
        array $responseDocumentations,
        bool $asQueryOperation = false
    ): OperationObject {
        $responseHeaders = $this->getResponseHeaders($route);

        return $this->generateOperation(
            $route,
            $requestDocumentation,
            $responseDocumentations,
            $responseHeaders,
            $asQueryOperation
        );
    }

    /**
     * @param array<int, array{statusCode: int, documentation: ApivalkResponseDocumentation}> $responseDocumentations
     * @param array<string, HeaderObject>                                                     $responseHeaders
     */
    private function generateOperation(
        Route $route,
        ApivalkRequestDocumentation $requestDocumentation,
        array $responseDocumentations,
        array $responseHeaders,
        bool $asQueryOperation = false
    ): OperationObject {
        $parameterGenerator = new ParameterGenerator();
        $requestBodyGenerator = new RequestBodyGenerator();
        $responseGenerator = new ResponseGenerator();

        $parameters = [];
        foreach ($requestDocumentation->getPathProperties() as $pathProperty) {
            $parameters[] = $parameterGenerator->generate($pathProperty, 'path');
        }

        foreach ($requestDocumentation->getQueryProperties() as $pathProperty) {
            $parameters[] = $parameterGenerator->generate($pathProperty, 'query');
        }

        $orderProperty = self::getOrderProperty($route);
        if ($orderProperty instanceof StringProperty) {
            $parameters[] = $parameterGenerator->generate($orderProperty, 'query');
        }

        foreach (self::getPaginationProperties($route) as $paginationProperty) {
            $parameters[] = $parameterGenerator->generate($paginationProperty, 'query');
        }

        if ($asQueryOperation) {
            // The filters travel in the body of a QUERY request, not in the query string.
        } elseif ($this->flatFilters) {
            foreach (self::getFilterProperties($route) as $filterProperty) {
                $parameters[] = $parameterGenerator->generate($filterProperty, 'query');
            }
        } else {
            foreach ($route->getFilters() as $filter) {
                $parameters[] = ParameterObject::forFilter($filter);
            }
        }

        if ($this->documentLocaleHeaders) {
            $acceptLanguageProperty = new StringProperty(
                'Accept-Language',
                'BCP 47 language tag for content negotiation (e.g. en, de-DE).'
            );
            $acceptLanguageProperty->setIsRequired(false);
            $acceptLanguageProperty->setExample('en');
            $parameters[] = $parameterGenerator->generate($acceptLanguageProperty, 'header');
        }

        $responses = [];
        $documentedStatusCodes = [];

        foreach ($responseDocumentations as $responseDoc) {
            $statusCode = $responseDoc['statusCode'];
            $documentedStatusCodes[$statusCode] = true;

            // Pagination describes the payload the route pages through, never an error body.
            $isSuccess = $statusCode >= 200 && $statusCode < 300;

            $responses[] = $responseGenerator->generate(
                $statusCode,
                $responseDoc['documentation'],
                $isSuccess ? $route : null,
                $responseHeaders
            );
        }

        foreach ($this->getFrameworkResponseClasses($route, $requestDocumentation) as $responseClass) {
            if (isset($documentedStatusCodes[$responseClass::getStatusCode()])) {
                continue;
            }

            $responses[] = $responseGenerator->generate(
                $responseClass::getStatusCode(),
                $responseClass::getDocumentation(),
                null,
                $responseHeaders
            );
        }

        $method = $asQueryOperation ? HttpMethodEnum::Query : $route->getMethod();
        $requestBody = $asQueryOperation
            ? $this->getFilterRequestBody($route)
            : $requestBodyGenerator->generate($requestDocumentation, $route);

        return new OperationObject(
            $method,
            $route->getTags(),
            $route->getSummary(),
            $route->getDescription(),
            \sprintf('%s_%s', $route->getUrl(), $method->value),
            $parameters,
            $requestBody,
            $responses,
            $route->getRouteAuthorization()
        );
    }

    /**
     * The responses the framework produces around the controller. A controller body never
     * constructs these, so they are derived from what the route switches on: no authorization
     * means no 401, no rate limit means no 429, no path parameter means nothing to not find.
     *
     * @return array<int, class-string<AbstractApivalkResponse>>
     */
    private function getFrameworkResponseClasses(
        Route $route,
        ApivalkRequestDocumentation $requestDocumentation
    ): array {
        $responseClasses = [MethodNotAllowedApivalkResponse::class];

        $routeAuthorization = $route->getRouteAuthorization();

        if ($routeAuthorization instanceof RouteAuthorization) {
            $responseClasses[] = UnauthorizedApivalkResponse::class;

            // SecurityMiddleware answers 403 only where there is a scope or permission to fail.
            if ($routeAuthorization->getRequiredScopes() !== []
                || $routeAuthorization->getRequiredPermissions() !== []
            ) {
                $responseClasses[] = ForbiddenApivalkResponse::class;
            }
        }

        if ($route->getRateLimit() instanceof RateLimitInterface) {
            $responseClasses[] = TooManyRequestsApivalkResponse::class;
        }

        if ($this->hasValidatableInput($route, $requestDocumentation)) {
            $responseClasses[] = BadValidationApivalkResponse::class;
        }

        if ($route->getPathProperties() !== []) {
            $responseClasses[] = NotFoundApivalkResponse::class;
        }

        return $responseClasses;
    }

    /**
     * Pagination, sorting and filtering reach the validator as query properties even though the
     * documentation carries them as parameters, so the route has to be asked as well.
     */
    private function hasValidatableInput(
        Route $route,
        ApivalkRequestDocumentation $requestDocumentation
    ): bool {
        return $requestDocumentation->getBodyProperties() !== []
            || $requestDocumentation->getQueryProperties() !== []
            || $requestDocumentation->getPathProperties() !== []
            || $requestDocumentation->getFileProperties() !== []
            || $route->getPathProperties() !== []
            || $route->getPagination() instanceof Pagination
            || $route->getSortings() !== []
            || $route->getFilters() !== [];
    }

    /**
     * The QUERY body mirrors the query parameters: one property per field, an object of
     * operators for a field that allows several, the operator's own schema for a field
     * that allows one.
     */
    private function getFilterRequestBody(Route $route): ?RequestBodyObject
    {
        $properties = [];

        foreach ($route->getFilters() as $filter) {
            $properties[$filter->getField()] = ParameterObject::forFilter($filter)->toArray()['schema'];
        }

        if ($properties === []) {
            return null;
        }

        return new RequestBodyObject(
            new MediaTypeObject(SchemaObject::raw([
                'type' => 'object',
                'properties' => $properties,
                'additionalProperties' => false,
            ])),
            'Filter conditions, one property per field.',
            false
        );
    }

    /**
     *
     * @return AbstractProperty[]
     */
    public static function getPaginationProperties(Route $route): array
    {
        if (!$route->getPagination() instanceof Pagination) {
            return [];
        }

        $properties = [];
        $paginationType = $route->getPagination()->getType();
        $maxLimit = $route->getPagination()->getMaxLimit();

        $properties[] = $paginationType === PaginationTypeEnum::Page
            ? self::createItemCountProperty(
                'page_size',
                \sprintf('Number of items per page. Maximum value is %s.', $maxLimit),
                $maxLimit
            )
            : self::createItemCountProperty(
                'limit',
                \sprintf('Maximum number of items per page. Maximum value is %s.', $maxLimit),
                $maxLimit
            );

        switch ($paginationType) {
            case PaginationTypeEnum::Offset:
                $offsetProperty = new IntegerProperty(
                    'offset',
                    'Number of items to skip before starting to collect the result set (>= 0).',
                    IntegerFormatEnum::Int64
                );

                $offsetProperty->setExample('0');
                $offsetProperty->setMinimumValue(0);
                $offsetProperty->setIsRequired(false);

                $properties[] = $offsetProperty;

                break;

            case PaginationTypeEnum::Cursor:
                $cursorProperty = new StringProperty(
                    'cursor',
                    'Opaque cursor returned by the API. Use it to fetch the next page. Do not construct manually.'
                );

                $cursorProperty->setExample('eyJpZCI6MTIzfQ==');
                $cursorProperty->setIsRequired(false);

                $properties[] = $cursorProperty;

                break;

            case PaginationTypeEnum::Page:
                $pageProperty = new IntegerProperty(
                    'page',
                    'Page number to retrieve (starting from 1).',
                    IntegerFormatEnum::Int64
                );

                $pageProperty->setExample('1');
                $pageProperty->setMinimumValue(1);
                $pageProperty->setIsRequired(false);

                $properties[] = $pageProperty;

                break;
        }

        return $properties;
    }

    /**
     * Query parameters a route still accepts but no longer documents in the OpenAPI spec.
     * The request documentation needs them, or the query bag drops them unvalidated.
     *
     * @deprecated since 4.1, removed in 5.0 together with the `limit` alias of `page_size`.
     *             See https://github.com/apivalk/apivalk/issues/194
     *
     * @return AbstractProperty[]
     */
    public static function getPaginationAliasProperties(Route $route): array
    {
        $pagination = $route->getPagination();

        if (!$pagination instanceof Pagination || $pagination->getType() !== PaginationTypeEnum::Page) {
            return [];
        }

        return [
            self::createItemCountProperty(
                'limit',
                'Deprecated alias for `page_size`, removed in 5.0.',
                $pagination->getMaxLimit()
            ),
        ];
    }

    private static function createItemCountProperty(string $name, string $description, int $maxLimit): IntegerProperty
    {
        $property = new IntegerProperty($name, $description, IntegerFormatEnum::Int64);
        $property->setExample('10');
        $property->setMinimumValue(1);
        $property->setMaximumValue($maxLimit);
        $property->setIsRequired(false);

        return $property;
    }

    public static function getOrderProperty(Route $route): ?StringProperty
    {
        if (\count($route->getSortings()) === 0) {
            return null;
        }

        $fields = [];

        foreach ($route->getSortings() as $ordering) {
            $fields[] = preg_quote($ordering->getField(), '/');
        }

        $group = implode('|', $fields);

        // Same grammar as SortingPopulationStrategy: the prefix is optional and whitespace is trimmed, which
        // also covers an unencoded + that the query string decodes to a space.
        $regex = \sprintf(
            '/^\s*[+-]?(%s)(\s*,\s*[+-]?(%s))*\s*$/',
            $group,
            $group
        );

        $defaultOrder = array_map(
            static fn(Sort $sort): string => ($sort->isDesc() ? '-' : '+') . $sort->getField(),
            $route->getSortings()
        );

        $orderProperty = new StringProperty(
            'order_by',
            \sprintf(
                'Comma-separated list of fields. A field prefixed with - sorts descending, no prefix or + sorts'
                . ' ascending. Default: %s.',
                implode(',', $defaultOrder)
            )
        );

        $exampleParts = [];
        foreach ($fields as $index => $field) {
            $prefix = $index === 0 ? '+' : '-';
            $exampleParts[] = $prefix . $field;
        }

        $example = implode(',', $exampleParts);

        $orderProperty->setPattern($regex);
        $orderProperty->setIsRequired(false);
        $orderProperty->setExample($example);

        return $orderProperty;
    }

    /**
     *
     * @return AbstractProperty[]
     */
    public static function getFilterProperties(Route $route): array
    {
        if (\count($route->getFilters()) === 0) {
            return [];
        }

        $properties = [];

        foreach ($route->getFilters() as $filter) {
            // A clone: the filter's own property is shared with the route and must keep its settings.
            $filterProperty = clone $filter->getProperty();
            $filterProperty->setIsRequired(false);

            $properties[] = $filterProperty;
        }

        return $properties;
    }

    /**
     * @return array<string, HeaderObject>
     */
    private function getResponseHeaders(Route $route): array
    {
        $headers = [];

        if ($this->documentLocaleHeaders) {
            $headers['Content-Language'] = new HeaderObject(
                'The locale of the response content (BCP 47 language tag).',
                false,
                ['type' => 'string', 'example' => 'en']
            );
        }

        if ($route->getRateLimit() instanceof RateLimitInterface) {
            $headers['X-RateLimit-Limit'] = new HeaderObject(
                \sprintf(
                    'The maximum number of requests allowed within the time window (%d seconds).',
                    $route->getRateLimit()->getWindowInSeconds()
                ),
                false,
                ['type' => 'integer', 'example' => $route->getRateLimit()->getMaxAttempts()]
            );
            $headers['X-RateLimit-Remaining'] = new HeaderObject(
                'The number of requests remaining in the current time window.',
                false,
                ['type' => 'integer', 'minimum' => 0]
            );
            $headers['X-RateLimit-Reset'] = new HeaderObject(
                'The UTC epoch timestamp (in seconds) when the rate limit window resets.',
                false,
                ['type' => 'integer', 'format' => 'int64']
            );
            $headers['Retry-After'] = new HeaderObject(
                'Seconds to wait before retrying. Present only when the rate limit has been exceeded.',
                false,
                ['type' => 'integer', 'format' => 'int64']
            );
        }

        return $headers;
    }
}
