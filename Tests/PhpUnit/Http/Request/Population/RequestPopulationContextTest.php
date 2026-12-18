<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Request\Population;

use apivalk\apivalk\Documentation\ApivalkRequestDocumentation;
use apivalk\apivalk\Http\Request\Population\RequestPopulationContext;
use apivalk\apivalk\Router\Route\Route;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

final class RequestPopulationContextTest extends TestCase
{
    private function context(ServerRequest $serverRequest): RequestPopulationContext
    {
        return new RequestPopulationContext(Route::get('/'), new ApivalkRequestDocumentation(), $serverRequest);
    }

    public function testDateTimeTimezoneIsReadFromTheRequestAttribute(): void
    {
        $timezone = new \DateTimeZone('Europe/Berlin');

        $context = $this->context(
            new ServerRequest('GET', '/')->withAttribute(RequestPopulationContext::DATE_TIME_TIMEZONE_ATTRIBUTE, $timezone)
        );

        $this->assertSame($timezone, $context->getDateTimeTimezone());
    }

    public function testDateTimeTimezoneIsNullWithoutTheAttribute(): void
    {
        $this->assertNull($this->context(new ServerRequest('GET', '/'))->getDateTimeTimezone());
    }

    public function testDateTimeTimezoneIgnoresAnAttributeThatIsNotATimezone(): void
    {
        $context = $this->context(
            new ServerRequest('GET', '/')->withAttribute(RequestPopulationContext::DATE_TIME_TIMEZONE_ATTRIBUTE, 'Europe/Berlin')
        );

        $this->assertNull($context->getDateTimeTimezone());
    }
}
