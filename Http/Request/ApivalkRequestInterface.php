<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\Request;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Documentation\ApivalkRequestDocumentation;
use apivalk\apivalk\Http\i18n\Locale;
use apivalk\apivalk\Http\Request\File\FileBag;
use apivalk\apivalk\Http\Request\Parameter\ParameterBag;
use apivalk\apivalk\Router\RateLimit\RateLimitResult;
use apivalk\apivalk\Router\Route\Filter\FilterBag;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Router\Route\Sort\SortBag;
use apivalk\apivalk\Security\AuthIdentity\AbstractAuthIdentity;
use Psr\Http\Message\ServerRequestInterface;

interface ApivalkRequestInterface
{
    public static function getDocumentation(): ApivalkRequestDocumentation;

    public function populate(
        Route $route,
        ApivalkRequestDocumentation $documentation,
        ServerRequestInterface $serverRequest
    ): void;

    public function getRuntimeDocumentation(): ApivalkRequestDocumentation;

    /**
     * The PSR-7 request as the controller receives it, after every middleware: attributes and headers a PSR-15
     * middleware added are readable here.
     */
    public function getServerRequest(): ServerRequestInterface;

    public function setServerRequest(ServerRequestInterface $serverRequest): void;

    /** The ApivalkTraceId of this request, the one Apivalk's log lines carry. */
    public function getApivalkTraceId(): string;

    public function setApivalkTraceId(string $apivalkTraceId): void;

    public function getMethod(): HttpMethodEnum;

    public function getIp(): ?string;

    public function setIp(?string $ip): void;

    public function header(): ParameterBag;

    public function query(): ParameterBag;

    public function body(): ParameterBag;

    public function path(): ParameterBag;

    public function sorting(): SortBag;

    public function filtering(): FilterBag;

    /**
     * @return mixed|null
     */
    public function paginator();

    public function file(): FileBag;

    public function getAuthIdentity(): AbstractAuthIdentity;

    public function setAuthIdentity(AbstractAuthIdentity $authIdentity): void;

    public function setRateLimitResult(RateLimitResult $rateLimitResult): void;

    public function getRateLimitResult(): ?RateLimitResult;

    public function getLocale(): Locale;

    public function setLocale(Locale $locale): void;
}
