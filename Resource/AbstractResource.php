<?php

declare(strict_types=1);

namespace apivalk\apivalk\Resource;

use apivalk\apivalk\Documentation\OpenAPI\Object\TagObject;
use apivalk\apivalk\Documentation\Property\AbstractProperty;
use apivalk\apivalk\Http\Request\ApivalkRequestInterface;
use apivalk\apivalk\Http\Request\Parameter\ParameterBagFactory;
use apivalk\apivalk\Router\Route\Filter\FilterInterface;
use apivalk\apivalk\Router\Route\Sort\Sort;

abstract class AbstractResource
{
    /** @var array<string, mixed> */
    private array $data = [];
    /** @var AbstractProperty[] */
    private array $properties = [];

    /**
     * Never overwrite __construct() in child classes.
     */
    final public function __construct()
    {
        $this->init();
    }

    abstract protected function init(): void;

    abstract public function getName(): string;

    public function getPluralName(): string
    {
        return $this->getName() . 's';
    }

    /**
     * Filters this resource exposes for list endpoints. List controllers use this as the default
     * catalog; each controller may expose a subset via its own filters() hook.
     *
     * @return FilterInterface[]
     */
    public function availableFilters(): array
    {
        return [];
    }

    /**
     * Sortings this resource exposes for list endpoints. List controllers use this as the default
     * catalog; each controller may expose a subset via its own sortings() hook.
     *
     * @return Sort[]
     */
    public function availableSortings(): array
    {
        return [];
    }

    /**
     * OpenAPI tags that group operations for this resource. Controllers default to these; a
     * controller may override via its tags() hook.
     *
     * @return TagObject[]
     */
    public function tags(): array
    {
        return [];
    }

    /**
     * Return a property name array of properties that should be excluded from the given mode.
     *
     * Example:
     *
     * if ($mode === ResourceModeEnum::List) {
     *   return ['password'];
     * }
     *
     * In the list this property will not be returned or included in an array.
     *
     * @return string[]
     */
    abstract public function excludeFromMode(ResourceModeEnum $mode): array;

    protected function addProperty(AbstractProperty $property): void
    {
        $this->properties[$property->getPropertyName()] = $property;
    }

    public function hasProperty(string $propertyName): bool
    {
        return \array_key_exists($propertyName, $this->properties);
    }

    /**
     * @return AbstractProperty[]
     */
    public function getProperties(): array
    {
        return $this->properties;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function byArray(array $data): self
    {
        $resource = new static();

        foreach ($data as $propertyName => $value) {
            if (!$resource->hasProperty($propertyName)) {
                continue;
            }

            $resource->__set(
                $propertyName,
                ParameterBagFactory::typeCastValueByProperty($value, $resource->getProperties()[$propertyName])
            );
        }

        return $resource;
    }

    /** @return static */
    public static function byRequest(ApivalkRequestInterface $apivalkRequest): self
    {
        $resource = new static();

        foreach ($apivalkRequest->body()->getIterator() as $bodyParameter) {
            if (!$resource->hasProperty($bodyParameter->getName())) {
                continue;
            }

            $resource->__set($bodyParameter->getName(), $bodyParameter->getValue());
        }

        return $resource;
    }

    public function __set(string $propertyName, mixed $value): void
    {
        $this->data[$propertyName] = $value;
    }

    public function has(string $propertyName): bool
    {
        return isset($this->data[$propertyName]);
    }

    public function __get(string $propertyName): mixed
    {
        return $this->data[$propertyName] ?? null;
    }

    /** @return array<string, mixed> */
    public function toArray(ResourceModeEnum $mode): array
    {
        $excluded = $this->excludeFromMode($mode);
        $data = [];

        foreach ($this->data as $propertyName => $value) {
            if (\in_array($propertyName, $excluded, true)) {
                continue;
            }

            $data[$propertyName] = $value;
        }

        return $data;
    }
}
