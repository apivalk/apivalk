<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\OpenAPI;

use apivalk\apivalk\Documentation\OpenAPI\Object\TagObject;
use apivalk\apivalk\Apivalk;
use apivalk\apivalk\Documentation\OpenAPI\Generator\PathsGenerator;
use apivalk\apivalk\Documentation\OpenAPI\Object\ComponentsObject;
use apivalk\apivalk\Documentation\OpenAPI\Object\InfoObject;
use apivalk\apivalk\Documentation\OpenAPI\Object\ServerObject;
use apivalk\apivalk\Router\Route\Route;

class OpenAPIGenerator
{
    private readonly OpenAPI $openApi;
    private bool $forceIncludeExcludedRoutes = false;
    private bool $prettyPrint = false;
    /** @var string[] */
    private array $onlyWithTags = [];
    /** @var array<string, string|int|float|bool> */
    private array $onlyWithMetadata = [];

    public const FORMAT_JSON = 'json';

    /**
     * @param ServerObject[]        $servers
     * @param bool                  $flatFilters           When false (default), the form follows the operators a
     *                                                     field declares: one operator is a flat query parameter
     *                                                     (?status=active), several are a deepObject parameter
     *                                                     (?amount[gte]=10). When true, multi-operator fields are
     *                                                     flattened as well and resolve to the first declared
     *                                                     operator. Both formats work at runtime regardless.
     */
    public function __construct(
        private readonly Apivalk $apivalk,
        ?InfoObject $infoObject = null,
        array $servers = [],
        ?ComponentsObject $componentsObject = null,
        private readonly bool $documentLocaleHeaders = true,
        private readonly bool $flatFilters = false
    ) {
        $this->openApi = new OpenAPI();
        $this->openApi->setSecuritySchemes($this->apivalk->getSecuritySchemes());

        if ($infoObject instanceof InfoObject) {
            $this->openApi->setInfo($infoObject);
        }

        if ($componentsObject instanceof ComponentsObject) {
            $this->openApi->setComponents($componentsObject);
        }

        foreach ($servers as $server) {
            $this->openApi->addServer($server);
        }
    }

    /**
     * Document routes that are marked with `Route::excludeFromDocumentation()` anyway.
     *
     * Meant for an internal spec generated next to the public one, not as a default.
     */
    public function forceIncludeExcludedRoutes(bool $force = true): self
    {
        $this->forceIncludeExcludedRoutes = $force;

        return $this;
    }

    /**
     * Indent the generated JSON, e.g. for a spec committed to the repository where diffs are read.
     */
    public function prettyPrint(bool $prettyPrint = true): self
    {
        $this->prettyPrint = $prettyPrint;

        return $this;
    }

    /**
     * Restrict the document to routes carrying at least one of the given tag names.
     *
     * Tag names are matched exactly and case sensitively. An empty list (default) documents
     * every route, including untagged ones. A non-empty list drops untagged routes.
     *
     * @param string[] $tagNames
     */
    public function onlyWithTags(array $tagNames): self
    {
        foreach ($tagNames as $tagName) {
            if ($tagName === '') {
                throw new \InvalidArgumentException('onlyWithTags() does not accept an empty tag name.');
            }
        }

        $this->onlyWithTags = $tagNames;

        return $this;
    }

    /**
     * Restrict the document to routes carrying every given metadata pair (`Route::metadata()`).
     *
     * This is AND: a route needs all pairs, while `onlyWithTags()` is OR (any one tag). Values
     * are compared strictly, so `1` does not match `'1'`. Combined with `onlyWithTags()`, a route
     * has to pass both. An empty array (default) documents every route.
     *
     * @param array<string, string|int|float|bool> $metadata
     */
    public function onlyWithMetadata(array $metadata): self
    {
        $this->onlyWithMetadata = $metadata;

        return $this;
    }

    public function generate(string $format = 'json'): string
    {
        $this->generatePaths();

        if ($format === self::FORMAT_JSON) {
            return $this->openApi->toJson($this->prettyPrint);
        }

        throw new \InvalidArgumentException(\sprintf('Format "%s" not supported', $format));
    }

    private function generatePaths(): void
    {
        $this->openApi->resetPaths();

        $pathsGenerator = new PathsGenerator($this->documentLocaleHeaders, $this->flatFilters);
        $routeMapping = [];
        $availableTagNames = [];
        $availableMetadataKeys = [];

        foreach ($this->apivalk->getRouter()->getRoutes() as $route) {
            if ($route['route']->isExcludedFromDocumentation() && !$this->forceIncludeExcludedRoutes) {
                continue;
            }

            foreach ($route['route']->getTags() as $tag) {
                $availableTagNames[$tag->getName()] = true;
            }

            foreach (\array_keys($route['route']->getMetadata()) as $key) {
                $availableMetadataKeys[$key] = true;
            }

            if (!$this->matchesTagFilter($route['route']) || !$this->matchesMetadataFilter($route['route'])) {
                continue;
            }

            $routeMapping[$route['route']->getUrl()][] =
                ['route' => $route['route'], 'controllerClass' => $route['controllerClass']];
        }

        $this->assertOnlyWithTagsAreAvailable(\array_keys($availableTagNames));
        $this->assertOnlyWithMetadataKeysAreAvailable(\array_keys($availableMetadataKeys));

        foreach ($routeMapping as $url => $routes) {
            $this->openApi->addPaths($pathsGenerator->generate($url, $routes));
        }
    }

    private function matchesTagFilter(Route $route): bool
    {
        if ($this->onlyWithTags === []) {
            return true;
        }
        return array_any(
            $route->getTags(),
            fn(TagObject $tag): bool => \in_array($tag->getName(), $this->onlyWithTags, true)
        );
    }

    private function matchesMetadataFilter(Route $route): bool
    {
        $routeMetadata = $route->getMetadata();

        return array_all(
            $this->onlyWithMetadata,
            fn(string|int|float|bool $value, string|int $key): bool => \array_key_exists($key, $routeMetadata)
                && $routeMetadata[$key] === $value
        );
    }

    /**
     * A tag name no documented route carries is a typo, not an empty section. Left alone it
     * produces a document without `paths`, which no longer validates against the OpenAPI schema.
     *
     * @param string[] $availableTagNames
     */
    private function assertOnlyWithTagsAreAvailable(array $availableTagNames): void
    {
        $unknownTagNames = \array_diff($this->onlyWithTags, $availableTagNames);

        if ($unknownTagNames === []) {
            return;
        }

        throw new \InvalidArgumentException(\sprintf(
            'Unknown OpenAPI tag(s) "%s" passed to onlyWithTags(). Documented routes carry: %s.',
            \implode('", "', $unknownTagNames),
            $availableTagNames === [] ? 'no tags at all' : '"' . \implode('", "', $availableTagNames) . '"'
        ));
    }

    /**
     * Same typo protection as for tags: a key no documented route carries would silently
     * produce a document without `paths`.
     *
     * @param list<int|string> $availableKeys
     */
    private function assertOnlyWithMetadataKeysAreAvailable(array $availableKeys): void
    {
        $unknownKeys = \array_diff(\array_keys($this->onlyWithMetadata), $availableKeys);

        if ($unknownKeys === []) {
            return;
        }

        throw new \InvalidArgumentException(\sprintf(
            'Unknown route metadata key(s) "%s" passed to onlyWithMetadata(). Documented routes carry: %s.',
            \implode('", "', $unknownKeys),
            $availableKeys === [] ? 'no metadata at all' : '"' . \implode('", "', $availableKeys) . '"'
        ));
    }
}
