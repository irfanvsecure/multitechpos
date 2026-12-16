<?php

namespace App\Cms;

/**
 * English is the main site; Arabic lives under /ar/ with the same slugs:
 *   page  ''          <->  'ar'
 *   page  'about-us'  <->  'ar/about-us'
 *   post  'my-post'   <->  'ar/my-post'
 * The pair is found from the slug, so no extra columns are needed and the MCP can manage
 * an Arabic page like any other page.
 */
class Locale
{
    public const DEFAULT = 'en';

    public const SUPPORTED = ['en' => ['name' => 'English', 'native' => 'English', 'dir' => 'ltr', 'og' => 'en_US', 'hreflang' => 'en'],
        'ar' => ['name' => 'Arabic', 'native' => 'العربية', 'dir' => 'rtl', 'og' => 'ar_AE', 'hreflang' => 'ar']];

    public static function current(): string
    {
        return app()->getLocale() === 'ar' ? 'ar' : 'en';
    }

    public static function isArabic(): bool
    {
        return self::current() === 'ar';
    }

    public static function dir(): string
    {
        return self::SUPPORTED[self::current()]['dir'];
    }

    /** '' for English, '/ar' for Arabic: put it after $base in links to pages. */
    public static function prefix(?string $locale = null): string
    {
        return ($locale ?? self::current()) === 'ar' ? '/ar' : '';
    }

    /** Locale of a request path such as /ar/contact/ or /contact/. */
    public static function ofPath(string $path): string
    {
        $path = trim($path, '/');

        return $path === 'ar' || str_starts_with($path, 'ar/') ? 'ar' : 'en';
    }

    public static function ofSlug(string $slug): string
    {
        return self::ofPath($slug);
    }

    /** Slug of the same page in the other language. */
    public static function counterpart(string $slug): string
    {
        return self::ofSlug($slug) === 'ar' ? self::englishSlug($slug) : self::arabicSlug($slug);
    }

    public static function arabicSlug(string $englishSlug): string
    {
        $englishSlug = trim($englishSlug, '/');

        return $englishSlug === '' ? 'ar' : 'ar/'.$englishSlug;
    }

    public static function englishSlug(string $slug): string
    {
        $slug = trim($slug, '/');
        if ($slug === 'ar') {
            return '';
        }

        return str_starts_with($slug, 'ar/') ? substr($slug, 3) : $slug;
    }

    /**
     * Paths of this page in every language it is published in, e.g. ['en' => '/contact/', 'ar' => '/ar/contact/'].
     * Only languages with a published page or live post are listed (used for hreflang and the switcher).
     *
     * @return array<string, string>
     */
    public static function alternates(string $currentPath): array
    {
        $slug = self::englishSlug(trim(preg_replace('/[?#].*$/s', '', $currentPath), '/'));

        return \Illuminate\Support\Facades\Cache::remember(Cms::cacheKey('alternates:'.$slug), 3600, function () use ($slug) {
            $out = [];
            foreach (array_keys(self::SUPPORTED) as $locale) {
                $localSlug = $locale === 'ar' ? self::arabicSlug($slug) : $slug;
                $exists = \App\Models\Page::query()->where('slug', $localSlug)->where('status', 'published')->exists()
                    || ($localSlug !== '' && $localSlug !== 'ar' && \App\Models\Post::query()->live()->where('slug', $localSlug)->exists());
                if ($exists) {
                    $out[$locale] = self::path('/'.$slug.'/', $locale);
                }
            }

            return $out;
        });
    }

    /**
     * Path for a menu link to a CMS page: the page in the current language when it is published,
     * else the English page, else null (the page was deleted or unpublished: leave the link out).
     */
    public static function pageLink(string $englishSlug): ?string
    {
        $englishSlug = trim($englishSlug, '/');
        $published = \Illuminate\Support\Facades\Cache::remember(Cms::cacheKey('published-pages'), 3600,
            fn () => array_flip(\App\Models\Page::query()->where('status', 'published')->pluck('slug')->all()));
        if (self::isArabic() && isset($published[self::arabicSlug($englishSlug)])) {
            return self::path('/'.$englishSlug.'/', 'ar');
        }

        return isset($published[$englishSlug]) ? self::path('/'.$englishSlug.'/', 'en') : null;
    }

    /**
     * Finished HTML of an Arabic page: links to /ar/x/ pages that have no Arabic version yet go straight
     * to the English /x/ (no 302 hop for visitors and crawlers). They turn Arabic by themselves once the page exists.
     */
    public static function directLinks(string $html, string $base = ''): string
    {
        $live = \Illuminate\Support\Facades\Cache::remember(Cms::cacheKey('live-slugs'), 3600, fn () => array_flip(array_merge(
            \App\Models\Page::query()->where('status', 'published')->pluck('slug')->all(),
            \App\Models\Post::query()->live()->pluck('slug')->all(),
        )));

        return preg_replace_callback('~(\shref="'.preg_quote($base, '~').')/ar/([^"?#]+?)(/?(?:[?#][^"]*)?")~', function ($m) use ($live) {
            $slug = trim($m[2], '/');

            return ! isset($live['ar/'.$slug]) && isset($live[$slug]) ? $m[1].'/'.$slug.$m[3] : $m[0];
        }, $html) ?? $html;
    }

    /**
     * Finished HTML of a page: WhatsApp answers crawlers with 429 (too many requests), which audits count as a broken
     * link on every page. So the link is in data-href and main.js puts it in place; without JavaScript the button
     * opens the contact page.
     */
    public static function whatsappLinks(string $html, string $base = ''): string
    {
        return preg_replace('~(<a\s[^>]*?)\bhref="(https://wa\.me/[^"]*)"~i', '$1href="'.$base.self::path('/contact/').'" data-href="$2"', $html) ?? $html;
    }

    /** A site path (/contact/) in the current or given locale (/ar/contact/). */
    public static function path(string $path, ?string $locale = null): string
    {
        preg_match('/^([^?#]*)(.*)$/s', $path, $m);
        $slug = self::englishSlug($m[1]);
        $english = $slug === '' ? '/' : '/'.$slug.'/';
        if (($locale ?? self::current()) === 'ar') {
            $english = $english === '/' ? '/ar/' : '/ar'.$english;
        }

        return $english.$m[2];
    }
}
