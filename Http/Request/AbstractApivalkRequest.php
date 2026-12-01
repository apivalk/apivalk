<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Request;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Documentation\ApivalkRequestDocumentation;
use apivalk\apivalk\Http\i18n\Locale;
use apivalk\apivalk\Http\Request\File\FileBag;
use apivalk\apivalk\Http\Request\Pagination\CursorPaginator;
use apivalk\apivalk\Http\Request\Pagination\OffsetPaginator;
use apivalk\apivalk\Http\Request\Pagination\PagePaginator;
use apivalk\apivalk\Http\Request\Parameter\ParameterBag;
use apivalk\apivalk\Http\Request\Population\RequestPopulationContext;
use apivalk\apivalk\Http\Request\Population\RequestPopulationStrategyCollection;
use apivalk\apivalk\Router\RateLimit\RateLimitResult;
use apivalk\apivalk\Router\Route\Filter\FilterBag;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Router\Route\Sort\SortBag;
use apivalk\apivalk\Security\AuthIdentity\AbstractAuthIdentity;
use Psr\Http\Message\ServerRequestInterface;

abstract class AbstractApivalkRequest implements ApivalkRequestInterface
{
    // Filled by populate() and the middleware before a controller sees the request; reading one
    // earlier fails with "must not be accessed before initialization" instead of returning null.
    private HttpMethodEnum $method;
    private ParameterBag $headerBag;
    private ParameterBag $queryParameterBag;
    private ParameterBag $bodyParameterBag;
    private ParameterBag $pathParameterBag;
    private FileBag $fileBag;
    private AbstractAuthIdentity $authIdentity;
    private ?string $ip = null;
    private ?RateLimitResult $rateLimitResult = null;
    private Locale $locale;
    private SortBag $sortBag;
    private FilterBag $filterBag;
    /** @var CursorPaginator|PagePaginator|OffsetPaginator|null */
    private $paginator;
    private ApivalkRequestDocumentation $documentation;
    private ServerRequestInterface $serverRequest;
    private string $apivalkTraceId;

    #[\Override]
    public function populate(
        Route $route,
        ApivalkRequestDocumentation $documentation,
        ServerRequestInterface $serverRequest
    ): void {
        $this->documentation = $documentation;
        $this->serverRequest = $serverRequest;

        $requestPopulationContext = new RequestPopulationContext($route, $documentation, $serverRequest);
        $requestPopulationStrategyCollection = new RequestPopulationStrategyCollection();

        foreach ($requestPopulationStrategyCollection->getAll() as $populationStrategy) {
            $populationStrategy->populate($this, $requestPopulationContext);
        }
    }

    #[\Override]
    public function getRuntimeDocumentation(): ApivalkRequestDocumentation
    {
        return $this->documentation;
    }

    #[\Override]
    public function getMethod(): HttpMethodEnum
    {
        return $this->method;
    }

    #[\Override]
    public function getIp(): ?string
    {
        return $this->ip;
    }

    #[\Override]
    public function header(): ParameterBag
    {
        return $this->headerBag;
    }

    #[\Override]
    public function query(): ParameterBag
    {
        return $this->queryParameterBag;
    }

    #[\Override]
    public function body(): ParameterBag
    {
        return $this->bodyParameterBag;
    }

    #[\Override]
    public function path(): ParameterBag
    {
        return $this->pathParameterBag;
    }

    #[\Override]
    public function file(): FileBag
    {
        return $this->fileBag;
    }

    #[\Override]
    public function sorting(): SortBag
    {
        return $this->sortBag;
    }

    #[\Override]
    public function filtering(): FilterBag
    {
        return $this->filterBag;
    }

    #[\Override]
    public function paginator()
    {
        return $this->paginator;
    }

    #[\Override]
    public function getAuthIdentity(): AbstractAuthIdentity
    {
        return $this->authIdentity;
    }

    #[\Override]
    public function setAuthIdentity(AbstractAuthIdentity $authIdentity): void
    {
        $this->authIdentity = $authIdentity;
    }

    #[\Override]
    public function setRateLimitResult(RateLimitResult $rateLimitResult): void
    {
        $this->rateLimitResult = $rateLimitResult;
    }

    #[\Override]
    public function getRateLimitResult(): ?RateLimitResult
    {
        return $this->rateLimitResult;
    }

    #[\Override]
    public function getLocale(): Locale
    {
        return $this->locale;
    }

    #[\Override]
    public function setLocale(Locale $locale): void
    {
        $this->locale = $locale;
    }

    public function setMethod(HttpMethodEnum $method): void
    {
        $this->method = $method;
    }

    public function setHeaderBag(ParameterBag $headerBag): void
    {
        $this->headerBag = $headerBag;
    }

    public function setQueryParameterBag(ParameterBag $queryParameterBag): void
    {
        $this->queryParameterBag = $queryParameterBag;
    }

    public function setPathParameterBag(ParameterBag $pathParameterBag): void
    {
        $this->pathParameterBag = $pathParameterBag;
    }

    public function setBodyParameterBag(ParameterBag $bodyParameterBag): void
    {
        $this->bodyParameterBag = $bodyParameterBag;
    }

    public function setFileBag(FileBag $fileBag): void
    {
        $this->fileBag = $fileBag;
    }

    #[\Override]
    public function getServerRequest(): ServerRequestInterface
    {
        return $this->serverRequest;
    }

    #[\Override]
    public function setServerRequest(ServerRequestInterface $serverRequest): void
    {
        $this->serverRequest = $serverRequest;
    }

    #[\Override]
    public function getApivalkTraceId(): string
    {
        return $this->apivalkTraceId;
    }

    #[\Override]
    public function setApivalkTraceId(string $apivalkTraceId): void
    {
        $this->apivalkTraceId = $apivalkTraceId;
    }

    #[\Override]
    public function setIp(?string $ip): void
    {
        $this->ip = $ip;
    }

    public function setSortBag(SortBag $sortBag): void
    {
        $this->sortBag = $sortBag;
    }

    public function setFilterBag(FilterBag $filterBag): void
    {
        $this->filterBag = $filterBag;
    }

    /**
     * @param CursorPaginator|OffsetPaginator|PagePaginator|null $paginator
     */
    public function setPaginator($paginator): void
    {
        $this->paginator = $paginator;
    }
}
