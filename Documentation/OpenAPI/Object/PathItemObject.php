<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Object;

/**
 * Class PathItemObject
 *
 * @see     https://swagger.io/specification/#path-item-object
 *
 * @package apivalk\apivalk\Documentation\OpenAPI\Object
 */
class PathItemObject implements ObjectInterface
{
    public function __construct(
        private readonly ?string $summary = null,
        private readonly ?string $description = null,
        private readonly ?OperationObject $get = null,
        private readonly ?OperationObject $put = null,
        private readonly ?OperationObject $post = null,
        private readonly ?OperationObject $delete = null,
        private readonly ?OperationObject $options = null,
        private readonly ?OperationObject $head = null,
        private readonly ?OperationObject $patch = null,
        private readonly ?OperationObject $trace = null,
        /** @var ParameterObject[] */
        private readonly array $parameters = [],
        private readonly ?OperationObject $query = null
    )
    {
    }

    public function getSummary(): ?string
    {
        return $this->summary;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getGet(): ?OperationObject
    {
        return $this->get;
    }

    public function getPut(): ?OperationObject
    {
        return $this->put;
    }

    public function getPost(): ?OperationObject
    {
        return $this->post;
    }

    public function getDelete(): ?OperationObject
    {
        return $this->delete;
    }

    public function getOptions(): ?OperationObject
    {
        return $this->options;
    }

    public function getHead(): ?OperationObject
    {
        return $this->head;
    }

    public function getPatch(): ?OperationObject
    {
        return $this->patch;
    }

    public function getTrace(): ?OperationObject
    {
        return $this->trace;
    }

    public function getQuery(): ?OperationObject
    {
        return $this->query;
    }

    /**
     * @return ParameterObject[]
     */
    public function getParameters(): array
    {
        return $this->parameters;
    }

    #[\Override]
    public function toArray(): array
    {
        $parameters = [];
        foreach ($this->parameters as $parameter) {
            $parameters[] = array_filter($parameter->toArray());
        }

        return [
            'description' => $this->description,
            'summary' => $this->summary,
            'get' => $this->get instanceof OperationObject ? array_filter($this->get->toArray()) : null,
            'put' => $this->put instanceof OperationObject ? array_filter($this->put->toArray()) : null,
            'post' => $this->post instanceof OperationObject ? array_filter($this->post->toArray()) : null,
            'delete' => $this->delete instanceof OperationObject ? array_filter($this->delete->toArray()) : null,
            'options' => $this->options instanceof OperationObject ? array_filter($this->options->toArray()) : null,
            'head' => $this->head instanceof OperationObject ? array_filter($this->head->toArray()) : null,
            'patch' => $this->patch instanceof OperationObject ? array_filter($this->patch->toArray()) : null,
            'trace' => $this->trace instanceof OperationObject ? array_filter($this->trace->toArray()) : null,
            'query' => $this->query instanceof OperationObject ? array_filter($this->query->toArray()) : null,
            'parameters' => $parameters,
        ];
    }
}
