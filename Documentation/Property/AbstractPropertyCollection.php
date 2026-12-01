<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Property;

use apivalk\apivalk\Resource\ResourceModeEnum;

/**
 * @implements \IteratorAggregate<int, AbstractProperty>
 */
abstract class AbstractPropertyCollection implements \IteratorAggregate
{
    /** @var AbstractProperty[] */
    private array $properties = [];

    abstract public function __construct(ResourceModeEnum $mode);

    public function addProperty(AbstractProperty $property): void
    {
        $this->properties[] = $property;
    }

    /**
     * @return \Iterator<int, AbstractProperty>
     */
    #[\Override]
    public function getIterator(): \Iterator
    {
        return new \ArrayIterator($this->properties);
    }
}
