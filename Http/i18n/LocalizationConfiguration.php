<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\i18n;

class LocalizationConfiguration
{
    /** @var array<string, Locale> */
    private array $supportedLocales = [];

    public function __construct(private readonly Locale $defaultLocale)
    {
    }

    public function addSupportedLocale(Locale $locale): void
    {
        $this->supportedLocales[$locale->getTag()] = $locale;
    }

    public function getDefaultLocale(): Locale
    {
        return $this->defaultLocale;
    }

    /**
     * @return array<string, Locale>
     */
    public function getSupportedLocales(): array
    {
        return $this->supportedLocales;
    }
}
