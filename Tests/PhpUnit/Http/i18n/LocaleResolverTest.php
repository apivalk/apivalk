<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PHPUnit\Http\i18n;

use apivalk\apivalk\Http\i18n\Locale;
use apivalk\apivalk\Http\i18n\LocaleResolver;
use apivalk\apivalk\Http\i18n\LocalizationConfiguration;
use PHPUnit\Framework\Attributes\DataProvider;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

final class LocaleResolverTest extends TestCase
{
    #[DataProvider('dataProviderResolve')]
    public function testResolve(?string $acceptLanguageHeader, string $expectedTag): void
    {
        $serverRequest = new ServerRequest('GET', '/');
        if ($acceptLanguageHeader !== null) {
            $serverRequest = $serverRequest->withHeader('Accept-Language', $acceptLanguageHeader);
        }

        $configuration = new LocalizationConfiguration(Locale::en());
        $configuration->addSupportedLocale(Locale::de());
        $configuration->addSupportedLocale(Locale::deAt());
        $configuration->addSupportedLocale(Locale::en());

        $locale = LocaleResolver::resolve($configuration, $serverRequest);

        $this->assertInstanceOf(Locale::class, $locale);
        $this->assertSame($expectedTag, $locale->getTag());
    }

    /**
     * @return \Iterator<string, array{string|null, string}>
     */
    public static function dataProviderResolve(): \Iterator
    {
        yield 'missing header returns default locale' => [null, 'en'];
        yield 'empty header returns default locale' => ['', 'en'];
        yield 'exact locale match' => ['de-AT,de;q=0.9,en;q=0.8', 'de-AT'];
        yield 'lowercase locale match' => ['de-at,de;q=0.9,en;q=0.8', 'de-AT'];
        yield 'underscore locale match' => ['de_AT,de;q=0.9,en;q=0.8', 'de-AT'];
        yield 'language fallback match' => ['de-DE,de;q=0.9,en;q=0.8', 'de'];
        yield 'default locale fallback' => ['fr-FR,fr;q=0.9,en;q=0.8', 'en'];
        yield 'higher quality wins' => ['en;q=0.8,de;q=0.9', 'de'];
        yield 'same quality keeps order' => ['en,de', 'en'];
        // without the q=0 rule de would win, it is the only supported tag in the header
        yield 'q=0 means not acceptable' => ['de;q=0,fr', 'en'];
    }
}
