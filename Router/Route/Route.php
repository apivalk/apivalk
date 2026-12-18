<?php

declare(strict_types=1);

namespace apivalk\apivalk\Router\Route;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Documentation\OpenAPI\Object\TagObject;
use apivalk\apivalk\Documentation\Property\AbstractProperty;
use apivalk\apivalk\Router\RateLimit\RateLimitInterface;
use apivalk\apivalk\Router\Route\Filter\FilterInterface;
use apivalk\apivalk\Router\Route\Pagination\Pagination;
use apivalk\apivalk\Router\Route\Sort\Sort;
use apivalk\apivalk\Security\RouteAuthorization;

class Route
{
    /** @var TagObject[] */
    private array $tags;
    /** @var Sort[] */
    private array $sortings;
    /** @var FilterInterface[] */
    private array $filters;

    /**
     * Query parameters the framework reads itself, so they cannot be filter fields.
     *
     * @var string[]
     */
    public const RESERVED_QUERY_PARAMETERS = ['order_by', 'offset', 'cursor', 'page', 'page_size', 'limit'];

    private bool $queryEnabled = false;
    /** @var AbstractProperty[] */
    private array $pathProperties = [];
    private bool $excludedFromDocumentation = false;
    /** @var array<string, string|int|float|bool> */
    private array $metadata = [];

    /**
     * @param TagObject[]             $tags
     * @param Sort[]|null             $sortings
     * @param FilterInterface[]|null  $filters
     */
    public function __construct(
        private readonly string $url,
        private readonly HttpMethodEnum $method,
        private ?string $description = null,
        private ?string $summary = null,
        ?array $tags = null,
        private ?RouteAuthorization $routeAuthorization = null,
        private ?RateLimitInterface $rateLimit = null,
        ?array $sortings = null,
        private ?Pagination $pagination = null,
        ?array $filters = null
    ) {
        $this->tags = $tags ?? [];
        $this->sortings = $sortings ?? [];
        $this->assertFilterFieldsAreAvailable($filters ?? []);
        $this->filters = $filters ?? [];
    }

    public static function get(string $url): self
    {
        return new self($url, HttpMethodEnum::Get);
    }

    public static function post(string $url): self
    {
        return new self($url, HttpMethodEnum::Post);
    }

    public static function delete(string $url): self
    {
        return new self($url, HttpMethodEnum::Delete);
    }

    public static function patch(string $url): self
    {
        return new self($url, HttpMethodEnum::Patch);
    }

    public static function put(string $url): self
    {
        return new self($url, HttpMethodEnum::Put);
    }

    /**
     * @param TagObject[] $tags
     */
    public function tags(array $tags): self
    {
        $this->tags = $tags;

        return $this;
    }

    public function routeAuthorization(RouteAuthorization $routeAuthorization): self
    {
        $this->routeAuthorization = $routeAuthorization;

        return $this;
    }

    public function rateLimit(RateLimitInterface $rateLimit): self
    {
        $this->rateLimit = $rateLimit;

        return $this;
    }

    /**
     * @param Sort[] $orderings
     */
    public function sorting(array $orderings): self
    {
        $this->sortings = $orderings;

        return $this;
    }

    public function pagination(Pagination $pagination): self
    {
        $this->pagination = $pagination;

        return $this;
    }

    /**
     * Also accept this route as an RFC 10008 QUERY request, where the filters arrive as a
     * JSON body instead of a query string. Opt-in, because gateways that do not know the
     * method drop it, and generated SDKs would otherwise expose two calls for one read.
     */
    public function enableQuery(): self
    {
        $this->queryEnabled = true;

        return $this;
    }

    public function isQueryEnabled(): bool
    {
        return $this->queryEnabled;
    }

    /**
     * @param FilterInterface[] $filters
     */
    public function filtering(array $filters): self
    {
        $this->assertFilterFieldsAreAvailable($filters);

        $this->filters = $filters;

        return $this;
    }

    public function pathProperty(AbstractProperty $property): self
    {
        $property->setIsRequired(true);
        $this->pathProperties[$property->getPropertyName()] = $property;

        return $this;
    }

    public function description(string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function summary(string $summary): self
    {
        $this->summary = $summary;

        return $this;
    }

    /**
     * Hides the route from generated documentation. Routing and access control are untouched,
     * the endpoint stays reachable at runtime.
     */
    public function excludeFromDocumentation(): self
    {
        $this->excludedFromDocumentation = true;

        return $this;
    }

    /**
     * Attach an application-defined key/value pair, e.g. an audience, without a visible tag.
     * It is not written into the OpenAPI document; `OpenAPIGenerator::onlyWithMetadata()` and
     * middleware (via `ApivalkContext::fromRequest($request)->getRoute()`) read it.
     */
    public function metadata(string $key, string|int|float|bool $value): self
    {
        if ($key === '') {
            throw new \InvalidArgumentException('Route metadata key must not be empty.');
        }

        // PHP stores a key like "7" as int 7, which would break the string keys getMetadata() promises.
        if ((string) (int) $key === $key) {
            throw new \InvalidArgumentException(\sprintf(
                'Route metadata key "%s" is numeric, PHP would store it as an integer. Use a name instead.',
                $key
            ));
        }

        $this->metadata[$key] = $value;

        return $this;
    }

    /** @return array<string, string|int|float|bool> */
    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function getSummary(): ?string
    {
        return $this->summary;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getMethod(): HttpMethodEnum
    {
        return $this->method;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getRouteAuthorization(): ?RouteAuthorization
    {
        return $this->routeAuthorization;
    }

    /** @return TagObject[] */
    public function getTags(): array
    {
        return $this->tags;
    }

    public function getRateLimit(): ?RateLimitInterface
    {
        return $this->rateLimit;
    }

    /**
     * @return Sort[]
     */
    public function getSortings(): array
    {
        return $this->sortings;
    }

    public function getPagination(): ?Pagination
    {
        return $this->pagination;
    }

    /**
     * Filters share the query string with the framework's own parameters, so a filter
     * field named after one of them would be ambiguous in flat notation.
     *
     * @param FilterInterface[] $filters
     */
    private function assertFilterFieldsAreAvailable(array $filters): void
    {
        $seen = [];

        foreach ($filters as $filter) {
            $field = $filter->getField();

            if (\in_array($field, self::RESERVED_QUERY_PARAMETERS, true)) {
                throw new \InvalidArgumentException(\sprintf(
                    'Filter field "%s" collides with the reserved query parameter "%s". Reserved: %s.',
                    $field,
                    $field,
                    \implode(', ', self::RESERVED_QUERY_PARAMETERS)
                ));
            }

            if (isset($seen[$field])) {
                throw new \InvalidArgumentException(\sprintf(
                    'Filter field "%s" is declared twice. Declare one filter with several operators instead.',
                    $field
                ));
            }

            $seen[$field] = true;
        }
    }

    /**
     * @return FilterInterface[]
     */
    public function getFilters(): array
    {
        return $this->filters;
    }

    /**
     * @return AbstractProperty[]
     */
    public function getPathProperties(): array
    {
        return $this->pathProperties;
    }

    public function isExcludedFromDocumentation(): bool
    {
        return $this->excludedFromDocumentation;
    }
}
