<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Object;

/**
 * Class ComponentsObject
 *
 * @see     https://swagger.io/specification/#components-object
 *
 * @package apivalk\apivalk\Documentation\OpenAPI\Object
 */
class ComponentsObject implements ObjectInterface
{
    /** @var array<string, SchemaObject> */
    private array $schemas = [];
    /** @var array<string, ResponseObject> */
    private array $responses = [];
    /** @var array<string, ParameterObject> */
    private array $parameters = [];
    /** @var array<string, RequestBodyObject> */
    private array $requestBodies = [];
    /** @var array<string, HeaderObject> */
    private array $headers = [];
    /** @var array<string, PathItemObject> */
    private array $pathItems = [];

    /** @return array<string, SchemaObject> */
    public function getSchemas(): array
    {
        return $this->schemas;
    }

    /** @param array<string, SchemaObject> $schemas */
    public function setSchemas(array $schemas): void
    {
        $this->schemas = $schemas;
    }

    /** @return array<string, ResponseObject> */
    public function getResponses(): array
    {
        return $this->responses;
    }

    /** @param array<string, ResponseObject> $responses */
    public function setResponses(array $responses): void
    {
        $this->responses = $responses;
    }

    /** @return array<string, ParameterObject> */
    public function getParameters(): array
    {
        return $this->parameters;
    }

    /** @param array<string, ParameterObject> $parameters */
    public function setParameters(array $parameters): void
    {
        $this->parameters = $parameters;
    }

    /** @return array<string, RequestBodyObject> */
    public function getRequestBodies(): array
    {
        return $this->requestBodies;
    }

    /** @param array<string, RequestBodyObject> $requestBodies */
    public function setRequestBodies(array $requestBodies): void
    {
        $this->requestBodies = $requestBodies;
    }

    /** @return array<string, HeaderObject> */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /** @param array<string, HeaderObject> $headers */
    public function setHeaders(array $headers): void
    {
        $this->headers = $headers;
    }

    /** @return array<string, PathItemObject> */
    public function getPathItems(): array
    {
        return $this->pathItems;
    }

    /** @param array<string, PathItemObject> $pathItems */
    public function setPathItems(array $pathItems): void
    {
        $this->pathItems = $pathItems;
    }

    #[\Override]
    public function toArray(): array
    {
        $schemas = array_map(
            static fn(SchemaObject $schema): array => array_filter($schema->toArray()),
            $this->schemas
        );

        $responses = array_map(
            static fn(ResponseObject $response): array => array_filter($response->toArray()),
            $this->responses
        );

        $parameters = array_map(
            static fn(ParameterObject $parameter): array => array_filter($parameter->toArray()),
            $this->parameters
        );

        $requestBodies = array_map(
            static fn(RequestBodyObject $requestBody): array => array_filter($requestBody->toArray()),
            $this->requestBodies
        );

        $headers = array_map(
            static fn(HeaderObject $header): array => array_filter($header->toArray()),
            $this->headers
        );

        $pathItems = array_map(
            static fn(PathItemObject $pathItem): array => array_filter($pathItem->toArray()),
            $this->pathItems
        );

        return array_filter(
            [
                'schemas' => $schemas,
                'responses' => $responses,
                'parameters' => $parameters,
                'requestBodies' => $requestBodies,
                'headers' => $headers,
                'pathItems' => $pathItems,
            ]
        );
    }
}
