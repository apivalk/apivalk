<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI\Object;

/**
 * Class RequestBodyObject
 *
 * @see     https://swagger.io/specification/#request-body-object
 *
 * @package apivalk\apivalk\Documentation\OpenAPI\Object
 */
class RequestBodyObject implements ObjectInterface
{
    public function __construct(
        private readonly MediaTypeObject $content,
        private readonly ?string $description = null,
        private readonly bool $required = true
    ) {
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getContent(): MediaTypeObject
    {
        return $this->content;
    }

    public function isRequired(): bool
    {
        return $this->required;
    }

    #[\Override]
    public function toArray(): array
    {
        return [
            'description' => $this->description,
            'content' => array_filter($this->content->toArray()),
            'required' => $this->required
        ];
    }
}
