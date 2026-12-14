<?php

namespace App\Cms;

/**
 * The interactive sections' industry copy (config/cro.php): which industry a page belongs to,
 * and whether that industry's "day" timeline fits the page.
 */
class Cro
{
    public static function config(): array
    {
        // read the file directly when the server's cached config predates config/cro.php (or its day_only)
        $cro = config('cro');

        return $cro && isset($cro['day_only']) ? $cro : require config_path('cro.php');
    }

    /** Industry key for a page slug (English or ar/...), e.g. "restaurant". */
    public static function industry(string $slug): string
    {
        $slug = Locale::englishSlug($slug) ?: 'home';
        $cro = self::config();
        foreach ($cro['match'] as $pattern => $key) {
            if (preg_match('/('.$pattern.')/i', $slug)) {
                return $key;
            }
        }

        return $cro['default'];
    }

    /**
     * Whether the industry's ready-made day timeline suits this page. Some industries match broadly
     * (food truck, coffee shop count as "restaurant") while their timeline is about one kind of business:
     * config cro.day_only limits it to the pages it was written for.
     */
    public static function dayFits(string $slug, string $industry): bool
    {
        $only = self::config()['day_only'][$industry] ?? null;

        return $only === null || (bool) preg_match('/('.$only.')/i', Locale::englishSlug($slug));
    }
}
