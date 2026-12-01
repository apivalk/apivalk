<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\i18n;

use Psr\Http\Message\ServerRequestInterface;

class LocaleResolver
{
    #[\NoDiscard]
    public static function resolve(
        LocalizationConfiguration $localizationConfiguration,
        ServerRequestInterface $serverRequest
    ): Locale {
        $acceptLanguageHeader = $serverRequest->getHeaderLine('Accept-Language');

        if (trim($acceptLanguageHeader) === '') {
            return $localizationConfiguration->getDefaultLocale();
        }

        $supportedLocales = $localizationConfiguration->getSupportedLocales();

        foreach (self::parseAcceptLanguageHeader($acceptLanguageHeader) as $tag) {
            $locale = new Locale($tag);
            $matchedLocale = self::matchSupportedLocale($locale, $supportedLocales);

            if ($matchedLocale instanceof Locale) {
                return $matchedLocale;
            }
        }

        return $localizationConfiguration->getDefaultLocale();
    }

    /**
     * @param array<string, Locale> $supportedLocales
     */
    private static function matchSupportedLocale(Locale $locale, array $supportedLocales): ?Locale
    {
        return $supportedLocales[$locale->getTag()] ?? $supportedLocales[$locale->getLanguage()] ?? null;
    }

    /**
     * @return array<int, string>
     */
    private static function parseAcceptLanguageHeader(string $acceptLanguageHeader): array
    {
        $parts = explode(',', $acceptLanguageHeader);
        $weightedLocales = [];

        foreach ($parts as $index => $part) {
            $part = trim($part);

            if ($part === '') {
                continue;
            }

            $segments = explode(';', $part);
            $tag = trim($segments[0]);

            if ($tag === '' || $tag === '*') {
                continue;
            }

            $quality = 1.0;

            foreach ($segments as $segment) {
                $segment = trim($segment);

                if (str_starts_with($segment, 'q=')) {
                    $value = substr($segment, 2);

                    if (is_numeric($value)) {
                        $quality = (float)$value;
                    }
                }
            }

            // RFC 9110 section 12.4.2: q=0 means "not acceptable", not "least preferred".
            if ($quality <= 0.0) {
                continue;
            }

            $weightedLocales[] = [
                'tag' => $tag,
                'quality' => $quality,
                'index' => $index,
            ];
        }

        usort($weightedLocales, static function (array $left, array $right): int {
            if ($left['quality'] === $right['quality']) {
                return $left['index'] <=> $right['index'];
            }

            if ($left['quality'] > $right['quality']) {
                return -1;
            }

            return 1;
        });

        return array_map(static fn(array $item): string => $item['tag'], $weightedLocales);
    }
}
