<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PHPUnit\Http\i18n;

use apivalk\apivalk\Http\i18n\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LocaleTest extends TestCase
{
    #[DataProvider('dataProviderLocaleFactory')]
    public function testStaticFactoryCreatesExpectedLocale(
        string $method,
        string $expectedTag,
        string $expectedLanguage,
        ?string $expectedRegion
    ): void {
        $locale = Locale::$method();

        $this->assertInstanceOf(Locale::class, $locale);

        $this->assertSame($expectedTag, $locale->getTag());
        $this->assertSame($expectedLanguage, $locale->getLanguage());
        $this->assertSame($expectedRegion, $locale->getRegion());
    }

    /**
     * @return \Iterator<string, array{string, string, string, string|null}>
     */
    public static function dataProviderLocaleFactory(): \Iterator
    {
        yield 'de' => ['de', 'de', 'de', null];
        yield 'en' => ['en', 'en', 'en', null];
        yield 'fr' => ['fr', 'fr', 'fr', null];
        yield 'deDe' => ['deDe', 'de-DE', 'de', 'DE'];
        yield 'deAt' => ['deAt', 'de-AT', 'de', 'AT'];
        yield 'deCh' => ['deCh', 'de-CH', 'de', 'CH'];
        yield 'enUs' => ['enUs', 'en-US', 'en', 'US'];
        yield 'enGb' => ['enGb', 'en-GB', 'en', 'GB'];
    }

    /** @return \Iterator<string, array{string, string, string|null}> */
    public static function tagsWithScriptsAndNumericRegions(): \Iterator
    {
        yield 'script and region' => ['zh-hant-tw', 'zh-Hant-TW', 'TW'];
        yield 'script without region' => ['SR-LATN', 'sr-Latn', null];
        yield 'numeric region' => ['es-419', 'es-419', '419'];
        yield 'variant' => ['de-ch-1996', 'de-CH-1996', 'CH'];
    }

    #[DataProvider('tagsWithScriptsAndNumericRegions')]
    public function testBcp47CasingAndRegion(string $tag, string $expectedTag, ?string $expectedRegion): void
    {
        $locale = new Locale($tag);

        $this->assertSame($expectedTag, $locale->getTag());
        $this->assertSame($expectedRegion, $locale->getRegion());
    }
}
