<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Request\Population;

use apivalk\apivalk\Documentation\ApivalkRequestDocumentation;
use apivalk\apivalk\Http\Request\Parameter\ParameterBagFactory;
use apivalk\apivalk\Router\Route\Route;
use Psr\Http\Message\ServerRequestInterface;

final readonly class RequestPopulationContext
{
    /** @var array<array-key, mixed> */
    private array $bodyValues;

    public function __construct(
        private Route $route,
        private ApivalkRequestDocumentation $documentation,
        private ServerRequestInterface $serverRequest
    ) {
        // Read once: the body bag and the filters of a QUERY request both need it.
        $this->bodyValues = ParameterBagFactory::readBodyValues($serverRequest);
    }

    public function getRoute(): Route
    {
        return $this->route;
    }

    public function getDocumentation(): ApivalkRequestDocumentation
    {
        return $this->documentation;
    }

    public function getServerRequest(): ServerRequestInterface
    {
        return $this->serverRequest;
    }

    /**
     * The decoded JSON body with the parsed form fields on top.
     *
     * @return array<array-key, mixed>
     */
    public function getBodyValues(): array
    {
        return $this->bodyValues;
    }
}
