<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PHPUnit\Http\i18n;

use apivalk\apivalk\Http\i18n\Locale;
use apivalk\apivalk\Http\i18n\LocalizationConfiguration;
use PHPUnit\Framework\TestCase;

final class LocalizationConfigurationTest extends TestCase
{
    public function testConstructorSetsDefaultLocale(): void
    {
        $defaultLocale = Locale::de();
        $configuration = new LocalizationConfiguration($defaultLocale);

        $this->assertSame($defaultLocale, $configuration->getDefaultLocale());
        $this->assertEmpty($configuration->getSupportedLocales());
    }

    public function testAddSupportedLocaleAddsLocaleUsingTagAsKey(): void
    {
        $configuration = new LocalizationConfiguration(Locale::de());
        $locale = Locale::en();

        $configuration->addSupportedLocale($locale);

        $this->assertSame([
            'en' => $locale,
        ], $configuration->getSupportedLocales());
    }

    public function testAddSupportedLocaleAddsMultipleLocales(): void
    {
        $configuration = new LocalizationConfiguration(Locale::de());
        $englishLocale = Locale::en();
        $frenchLocale = Locale::fr();

        $configuration->addSupportedLocale($englishLocale);
        $configuration->addSupportedLocale($frenchLocale);

        $this->assertSame([
            'en' => $englishLocale,
            'fr' => $frenchLocale,
        ], $configuration->getSupportedLocales());
    }

    public function testAddSupportedLocaleOverridesExistingLocaleWithSameTag(): void
    {
        $configuration = new LocalizationConfiguration(Locale::de());
        $firstLocale = new Locale('en');
        $secondLocale = Locale::en();

        $configuration->addSupportedLocale($firstLocale);
        $configuration->addSupportedLocale($secondLocale);

        $supportedLocales = $configuration->getSupportedLocales();

        $this->assertCount(1, $supportedLocales);
        $this->assertArrayHasKey('en', $supportedLocales);
        $this->assertSame($secondLocale, $supportedLocales['en']);
    }
}
