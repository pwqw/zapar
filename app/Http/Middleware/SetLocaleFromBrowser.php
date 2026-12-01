<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleFromBrowser
{
    private const array SUPPORTED_LOCALES = ['en', 'es'];

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $preferredLocale = self::getPreferredLocale($request);

        if ($preferredLocale) {
            app()->setLocale($preferredLocale);
        }

        return $next($request);
    }

    private static function getPreferredLocale(Request $request): ?string
    {
        $acceptLanguage = $request->header('Accept-Language');

        if (!is_string($acceptLanguage) || $acceptLanguage === '') {
            return null;
        }

        foreach (self::parseAcceptLanguage($acceptLanguage) as $language) {
            $locale = self::normalizeLocale($language);

            if (in_array($locale, self::SUPPORTED_LOCALES, true)) {
                return $locale;
            }
        }

        return null;
    }

    /**
     * @return list<string> The accepted locales, most preferred first.
     */
    private static function parseAcceptLanguage(string $acceptLanguage): array
    {
        $qualityByLocale = [];

        foreach (explode(',', $acceptLanguage) as $language) {
            $parts = explode(';', trim($language));
            $quality = 1.0;

            if (isset($parts[1]) && str_starts_with($parts[1], 'q=')) {
                $quality = (float) substr($parts[1], 2);
            }

            $qualityByLocale[trim($parts[0])] = $quality;
        }

        arsort($qualityByLocale);

        return array_keys($qualityByLocale);
    }

    private static function normalizeLocale(string $locale): string
    {
        return strtolower(explode('-', str_replace('_', '-', trim($locale)))[0]);
    }
}
