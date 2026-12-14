<?php

declare(strict_types=1);

namespace App\Support\Translation;

final class FragmentLocale
{
    public static function resolve(string $path, array $supportedLocales, string $fallback): string
    {
        // Embeddable fragments use /fragments/{locale}/{header|footer},
        // not the locale-prefixed path used by regular pages.
        if (preg_match('~^/fragments/([^/]+)/(?:header|footer)/?$~', $path, $matches)
            && in_array($matches[1], $supportedLocales, true)) {
            return $matches[1];
        }

        return $fallback;
    }

    public static function forPage($page): string
    {
        return self::resolve($page->getPath(), $page->localization->keys()->all(), current_path_locale($page));
    }

    public static function headerPath(string $locale, string $defaultLocale): string
    {
        return '/fragments/' . ($locale === '' || $locale === $defaultLocale ? '' : rawurlencode($locale) . '/') . 'header';
    }
}
