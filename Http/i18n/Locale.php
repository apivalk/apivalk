<?php

declare(strict_types=1);

namespace apivalk\apivalk\Http\i18n;

/**
 * Locale value object (BCP 47)
 *
 * - language: lowercase (de) - ISO 639-1
 * - region: uppercase (DE) - ISO 3166-1
 */
class Locale
{
    private readonly string $tag;

    public static function de(): self
    {
        return new self('de');
    }

    public static function en(): self
    {
        return new self('en');
    }

    public static function fr(): self
    {
        return new self('fr');
    }

    public static function deDe(): self
    {
        return new self('de-DE');
    }

    public static function deAt(): self
    {
        return new self('de-AT');
    }

    public static function deCh(): self
    {
        return new self('de-CH');
    }

    public static function enUs(): self
    {
        return new self('en-US');
    }

    public static function enGb(): self
    {
        return new self('en-GB');
    }

    public function __construct(string $tag)
    {
        $this->tag = $this->normalize($tag);
    }

    public function getTag(): string
    {
        return $this->tag;
    }

    /**
     * ISO 639-1
     */
    public function getLanguage(): string
    {
        return explode('-', $this->tag)[0];
    }

    /**
     * ISO 3166-1 (or a UN M.49 number such as 419). A script subtag before it is skipped: zh-Hant-TW is in TW.
     */
    public function getRegion(): ?string
    {
        $subtags = \array_slice(explode('-', $this->tag), 1);
        if (isset($subtags[0]) && \strlen($subtags[0]) === 4 && ctype_alpha($subtags[0])) {
            array_shift($subtags);
        }

        $region = $subtags[0] ?? null;
        if ($region === null) {
            return null;
        }

        $isRegion = (\strlen($region) === 2 && ctype_alpha($region))
            || (\strlen($region) === 3 && ctype_digit($region));

        return $isRegion ? $region : null;
    }

    private function normalize(string $tag): string
    {
        $tag = str_replace('_', '-', trim($tag));
        $parts = explode('-', $tag);

        $parts[0] = strtolower($parts[0]);

        // BCP 47 casing: a four-letter script is title case (zh-Hant-TW), a two-letter region upper case (de-DE),
        // everything else lower case (es-419, de-CH-1996).
        foreach (\array_slice($parts, 1, null, true) as $index => $subtag) {
            $parts[$index] = match (true) {
                \strlen($subtag) === 4 && ctype_alpha($subtag) => ucfirst(strtolower($subtag)),
                \strlen($subtag) === 2 => strtoupper($subtag),
                default => strtolower($subtag),
            };
        }

        return implode('-', $parts);
    }
}
