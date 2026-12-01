<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Request\Parameter;

/**
 * @implements \IteratorAggregate<array-key, Parameter>
 */
class ParameterBag implements \IteratorAggregate, \Countable
{
    /** @var Parameter[] */
    private array $parameters = [];

    public function set(Parameter $parameter): void
    {
        $this->parameters[$parameter->getName()] = $parameter;
    }

    public function has(string $key): bool
    {
        return isset($this->parameters[$key]);
    }

    public function get(string $key): ?Parameter
    {
        return $this->parameters[$key] ?? null;
    }

    /**
     * @return \Iterator<string, Parameter>
     */
    #[\Override]
    public function getIterator(): \Iterator
    {
        return new \ArrayIterator($this->parameters);
    }

    #[\Override]
    public function count(): int
    {
        return \count($this->parameters);
    }

    /**
     * Magic getter to direct access values of a parameter bag.
     *
     * $parameterBag->location_id is the same as $parameterBag->get('location_id')
     *
     * In requests, you can access all different bags like:
     * $request->body()
     * $request->query()
     * $request->file()
     * $request->path()
     * $request->header()
     *
     * @return bool|float|int|string|\DateTimeInterface|array<mixed>|null
     */
    public function __get(string $key): mixed
    {
        $parameter = $this->get($key);
        if (!$parameter instanceof Parameter) {
            return null;
        }

        return $parameter->getValue();
    }
}
