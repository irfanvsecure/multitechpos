<?php

namespace App\Cms;

use App\Models\Page;
use App\Models\PageSection;
use App\Models\Post;

/**
 * Turns stored sections into HTML. Must be called from inside a Blade view that is
 * rendering (cms/page), so components share its @push / @section state like @include did.
 */
class Renderer
{
    /** Guides stored as pages, not posts: the blog page lists them too, else they are 3-4 clicks from the home page. */
    private const GUIDE_PAGES = ['best-point-of-sale-system-for-salons-spas-2026', 'cloud-vs-traditional-pos-for-salons',
        'how-to-choose-a-point-of-sale-system-for-your-beauty-business', 'salon-appointment-management-reduce-no-shows-uae',
        'salon-management-software-features-uae-2026', 'salon-pos-systems-uae-increase-revenue'];

    public static function page(Page $page, string $base, string $current): string
    {
        $html = '';
        $blog = Locale::englishSlug($page->slug) === 'our-blogs';
        foreach ($page->sections as $section) {
            if ($section->is_visible) {
                $html .= self::section($section, $page, $base, $current)."\n";
                if ($blog && str_contains((string) $section->content, 'post-grid')) {
                    $html .= self::morePosts((string) $section->content, $base);
                    $blog = false;
                }
            }
        }

        return $html;
    }

    /** The live posts (newest first), then the guide pages, in the current language that the blog grid ($grid) does not link to. */
    private static function morePosts(string $grid, string $base): string
    {
        $posts = Post::query()->live()->orderByDesc('published_at')->orderByDesc('id')->get(['id', 'slug', 'title', 'cover_image'])->toBase();
        $guides = Page::query()->where('status', 'published')->with('seo')->orderByDesc('id')
            ->whereIn('slug', array_merge(self::GUIDE_PAGES, array_map(Locale::arabicSlug(...), self::GUIDE_PAGES)))->get()
            ->map(fn ($p) => (object) ['slug' => $p->slug, 'path' => $p->path, 'title' => $p->name, 'cover_image' => str_starts_with((string) $p->seo?->og_image, '/') ? $p->seo->og_image : null]);
        $posts = $posts->concat($guides)
            ->filter(fn ($p) => Locale::ofSlug($p->slug) === Locale::current() && ! str_contains($grid, $p->path.'"'));

        return view('partials.more-posts', ['posts' => $posts, 'base' => $base])->render();
    }

    public static function section(PageSection $section, ?Page $page, string $base, string $current): string
    {
        if ($section->type === 'component') {
            return self::component((string) $section->component, $section->attrs ?? [], $page, $base, $current);
        }

        $embeds = $section->embeds ?? [];

        return Placeholders::render($section->content, $base, function (int $n) use ($embeds, $page, $base, $current) {
            $embed = $embeds[$n - 1] ?? null;

            return $embed ? self::component($embed['component'], $embed['attrs'] ?? [], $page, $base, $current) : '';
        });
    }

    public static function component(string $name, array $attrs, ?Page $page, string $base, string $current): string
    {
        if (! Components::exists($name)) {
            return '';
        }

        return view(Components::view($name), self::resolve($attrs, $base, $current) + [
            'cmsPage' => $page, 'base' => $base, 'current' => $current,
        ])->render();
    }

    /** "$current" in attrs means this page's path; placeholders in strings are filled (not escaped: the partial escapes). */
    private static function resolve(array $attrs, string $base, string $current): array
    {
        array_walk_recursive($attrs, function (&$value) use ($base, $current) {
            if ($value === '$current') {
                $value = $current;
            } elseif (is_string($value) && str_contains($value, '{{')) {
                $value = Placeholders::render($value, $base, null, false);
            }
        });

        return $attrs;
    }

    /** Number of H1 elements the page renders (html sections + components). */
    public static function h1Count(iterable $sections): int
    {
        $count = 0;
        foreach ($sections as $s) {
            if (! $s->is_visible) {
                continue;
            }
            if ($s->type === 'component') {
                $count += Components::h1((string) $s->component);
            } else {
                $count += Sanitizer::h1Count($s->content);
                foreach ($s->embeds ?? [] as $e) {
                    $count += Components::h1($e['component'] ?? '');
                }
            }
        }

        return $count;
    }
}
