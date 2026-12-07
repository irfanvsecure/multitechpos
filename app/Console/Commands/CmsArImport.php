<?php

namespace App\Console\Commands;

use App\Cms\Cms;
use App\Cms\Locale;
use App\Cms\Translation\Memory;
use App\Cms\Translation\Segmenter;
use App\Models\Page;
use App\Models\Post;
use App\Models\SeoMeta;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Builds the Arabic site (/ar/...) from the English pages and posts plus the translation memory
 * (database/content-ar/tm/*.json): each English page/post is copied to ar/<slug> with its text
 * swapped for the Arabic, its links pointed at the Arabic pages, and its FAQs and SEO translated.
 *
 * By default only missing Arabic pages/posts are created, so edits made to Arabic pages through
 * the MCP are kept. --force rebuilds the given (or all) Arabic pages from English again.
 */
class CmsArImport extends Command
{
    protected $signature = 'cms:ar-import {slugs?* : English slugs to import (default: all; "home" = the home page)}
        {--force : Rebuild Arabic pages/posts that already exist}
        {--dry-run : Report only, write nothing}
        {--min-coverage=90 : Percent of the text of a page that must have a translation, else no Arabic page is made}';

    protected $description = 'Create the Arabic pages and posts from the English ones and the translation memory';

    private Memory $memory;

    /** @var array<string, true> English slugs of published pages and posts (for link rewriting) */
    private array $englishSlugs = [];

    public function handle(): int
    {
        $this->memory = Memory::load();
        if ($this->memory->count() === 0) {
            $this->warn('No translations found in database/content-ar/tm. Nothing imported.');

            return self::SUCCESS;
        }

        $only = array_map(fn ($s) => $s === 'home' ? '' : trim($s, '/'), $this->argument('slugs'));
        $pages = Page::query()->where('status', 'published')->with(['sections', 'seo', 'faqs'])->orderBy('id')->get()
            ->filter(fn ($p) => Locale::ofSlug($p->slug) === 'en');
        $posts = Post::query()->whereIn('status', ['published', 'scheduled'])->with(['seo', 'categories'])->orderBy('id')->get()
            ->filter(fn ($p) => Locale::ofSlug($p->slug) === 'en');
        foreach ($pages as $p) {
            $this->englishSlugs[$p->slug] = true;
        }
        foreach ($posts as $p) {
            $this->englishSlugs[$p->slug] = true;
        }

        $stats = ['created' => 0, 'rebuilt' => 0, 'skipped' => 0, 'untranslated' => 0];
        $untranslated = [];
        $missingBy = [];

        foreach ($pages as $page) {
            if ($only && ! in_array($page->slug, $only, true)) {
                continue;
            }
            if (($cov = $this->coverage($this->pageTexts($page))) < (int) $this->option('min-coverage')) {
                $stats['untranslated']++;
                $untranslated[] = '/'.$page->slug.'/ ('.$cov.'%)';
                continue;
            }
            $before = count($this->memory->missing);
            $result = $this->importPage($page);
            $stats[$result]++;
            if (($n = count($this->memory->missing) - $before) > 0) {
                $missingBy['/'.$page->slug] = $n;
            }
        }
        foreach ($posts as $post) {
            if ($only && ! in_array($post->slug, $only, true)) {
                continue;
            }
            if (($cov = $this->coverage($this->postTexts($post))) < (int) $this->option('min-coverage')) {
                $stats['untranslated']++;
                $untranslated[] = '/'.$post->slug.'/ ('.$cov.'%)';
                continue;
            }
            $before = count($this->memory->missing);
            $result = $this->importPost($post);
            $stats[$result]++;
            if (($n = count($this->memory->missing) - $before) > 0) {
                $missingBy['/'.$post->slug] = $n;
            }
        }

        if (! $this->option('dry-run')) {
            Cms::flush();
        }

        $this->info(($this->option('dry-run') ? '[dry run] ' : '')."Arabic pages/posts: {$stats['created']} created, {$stats['rebuilt']} rebuilt, {$stats['skipped']} already there, {$stats['untranslated']} not made (no translation yet).");
        if ($untranslated) {
            $this->warn('Not made, translate them first (cms:ar-extract): '.implode(', ', $untranslated));
        }
        if ($missingBy) {
            $this->warn(count($this->memory->missing).' text(s) had no translation and stayed in English (run cms:ar-extract to list them):');
            foreach (array_slice($missingBy, 0, 30, true) as $path => $n) {
                $this->line("  $path: $n");
            }
        }

        return self::SUCCESS;
    }

    private function importPage(Page $page): string
    {
        $slug = Locale::arabicSlug($page->slug);
        $existing = Page::withTrashed()->where('slug', $slug)->first();
        if ($existing && ! $this->option('force')) {
            return 'skipped';
        }
        if ($this->option('dry-run')) {
            $this->translatePageParts($page);

            return $existing ? 'rebuilt' : 'created';
        }

        DB::transaction(function () use ($page, $slug, $existing) {
            $parentId = null;
            if ($page->parent_id && ($parent = Page::query()->find($page->parent_id))) {
                $parentId = Page::query()->where('slug', Locale::arabicSlug($parent->slug))->value('id');
            }
            $fields = collect($page->getAttributes())->except(['id', 'slug', 'path', 'name', 'parent_id', 'created_at', 'updated_at', 'deleted_at'])->all();
            $fields['slug'] = $slug;
            $fields['path'] = Page::pathFor($slug);
            $fields['name'] = strip_tags($this->tr($page->name));
            $fields['parent_id'] = $parentId;

            if ($existing) {
                $existing->restore();
                $existing->fill($fields)->save();
                $existing->sections()->withTrashed()->forceDelete();
                $existing->faqs()->withTrashed()->forceDelete();
                $ar = $existing;
            } else {
                $ar = Page::query()->create($fields);
            }

            foreach ($page->sections as $section) {
                $ar->sections()->create([
                    'key' => $section->key,
                    'type' => $section->type,
                    'sort_order' => $section->sort_order,
                    'content' => $this->html($section->content),
                    'component' => $section->component,
                    'attrs' => $section->attrs === null ? null : $this->attrs($section->attrs),
                    'embeds' => $section->embeds === null ? null : array_map(fn ($e) => ['component' => $e['component']] + (isset($e['attrs']) ? ['attrs' => $this->attrs($e['attrs'])] : []), $section->embeds),
                    'is_visible' => $section->is_visible,
                ]);
            }
            foreach ($page->faqs as $faq) {
                $ar->faqs()->create([
                    'question' => Segmenter::attrs($faq->question, fn ($t) => $this->tr($t)),
                    'answer' => $this->links((string) Segmenter::attrs($faq->answer, fn ($t) => $this->tr($t))),
                    'sort_order' => $faq->sort_order,
                    'is_active' => $faq->is_active,
                ]);
            }
            $this->copySeo($page->seo, $ar);
        });

        return $existing ? 'rebuilt' : 'created';
    }

    private function importPost(Post $post): string
    {
        $slug = Locale::arabicSlug($post->slug);
        $existing = Post::withTrashed()->where('slug', $slug)->first();
        if ($existing && ! $this->option('force')) {
            return 'skipped';
        }
        if ($this->option('dry-run')) {
            $this->tr($post->title);
            $this->html($post->content);

            return $existing ? 'rebuilt' : 'created';
        }

        DB::transaction(function () use ($post, $slug, $existing) {
            $options = $post->options ?? [];
            if (isset($options['nav_prev']['path'])) {
                $options['nav_prev'] = ['path' => $this->localPath($options['nav_prev']['path']), 'title' => $this->tr((string) ($options['nav_prev']['title'] ?? ''))];
            }
            $fields = collect($post->getAttributes())->except(['id', 'created_at', 'updated_at', 'deleted_at'])->all();
            $fields['slug'] = $slug;
            $fields['title'] = $this->tr($post->title);
            $fields['excerpt'] = Segmenter::attrs($post->excerpt, fn ($t) => $this->tr($t));
            $fields['content'] = $this->html($post->content);
            $fields['options'] = $options ?: null;

            if ($existing) {
                $existing->restore();
                $existing->fill($fields)->save();
                $ar = $existing;
            } else {
                $ar = Post::query()->create($fields);
            }
            $ar->categories()->sync($post->categories->pluck('id'));
            $this->copySeo($post->seo, $ar);
        });

        return $existing ? 'rebuilt' : 'created';
    }

    /** Percent of the text (by characters) that has a translation. */
    private function coverage(array $texts): int
    {
        $total = 0;
        $known = 0;
        foreach ($texts as $text) {
            $total += strlen($text);
            $known += $this->memory->has($text) ? strlen($text) : 0;
        }

        return $total ? (int) floor($known * 100 / $total) : 100;
    }

    /** Every translatable text of a page (same segments as the import uses). */
    private function pageTexts(Page $page): array
    {
        $texts = [];
        $collect = function (string $t) use (&$texts) {
            $texts[] = $t;

            return $t;
        };
        Segmenter::plain($page->name, $collect);
        foreach ($page->sections as $s) {
            Segmenter::html($s->content, $collect);
            Segmenter::attrs($s->attrs ?? [], $collect);
        }
        foreach ($page->faqs as $f) {
            Segmenter::attrs($f->question, $collect);
            Segmenter::attrs($f->answer, $collect);
        }

        return $texts;
    }

    private function postTexts(Post $post): array
    {
        $texts = [];
        $collect = function (string $t) use (&$texts) {
            $texts[] = $t;

            return $t;
        };
        Segmenter::plain($post->title, $collect);
        Segmenter::html($post->content, $collect);

        return $texts;
    }

    private function translatePageParts(Page $page): void
    {
        $this->tr($page->name);
        foreach ($page->sections as $s) {
            $this->html($s->content);
            $this->attrs($s->attrs ?? []);
        }
        foreach ($page->faqs as $f) {
            Segmenter::attrs($f->question, fn ($t) => $this->tr($t));
            Segmenter::attrs($f->answer, fn ($t) => $this->tr($t));
        }
    }

    private function copySeo(?SeoMeta $seo, $owner): void
    {
        $owner->seo()->withTrashed()->forceDelete();
        if (! $seo) {
            return;
        }
        $fields = collect($seo->getAttributes())->except(['id', 'seoable_type', 'seoable_id', 'created_at', 'updated_at', 'deleted_at'])->all();
        foreach (['title', 'description', 'focus_keyword', 'og_title', 'og_description'] as $f) {
            $fields[$f] = Segmenter::plain($seo->{$f}, fn ($t) => $this->tr($t));
        }
        // An English canonical points at the English page; the Arabic page is canonical for itself.
        $fields['canonical'] = filled($seo->canonical) && str_starts_with($seo->canonical, '/') ? $this->localPath($seo->canonical) : null;
        $owner->seo()->create($fields);
    }

    private function tr(string $text): string
    {
        return $this->memory->get($text);
    }

    private function html(?string $html): ?string
    {
        return $html === null ? null : $this->links((string) Segmenter::html($html, fn ($t) => $this->tr($t)));
    }

    private function attrs(array $attrs): array
    {
        $attrs = Segmenter::attrs($attrs, fn ($t) => $this->tr($t));
        array_walk_recursive($attrs, function (&$value, $key) {
            if (is_string($value)) {
                $value = in_array($key, ['url', 'href', 'link'], true) && str_starts_with($value, '/') ? $this->localPath($value) : $this->links($value);
            }
        });

        return $attrs;
    }

    /** Point href="{{base}}/page/" (and "/page/") links at the Arabic page. Images and files stay. */
    private function links(string $html): string
    {
        if (! str_contains($html, 'href=')) {
            return $html;
        }

        return preg_replace_callback('/(\shref=")((?:\{\{\s*base\s*\}\}|https?:\/\/(?:www\.)?multitechpos\.com)?)(\/[^"]*)"/i', function ($m) {
            return $m[1].$m[2].$this->localPath($m[3]).'"';
        }, $html);
    }

    /** /page/#x -> /ar/page/#x when /page/ is an English page or post; anything else unchanged. */
    private function localPath(string $path): string
    {
        preg_match('/^([^?#]*)(.*)$/s', $path, $m);
        $slug = trim($m[1], '/');
        if (Locale::ofSlug($slug) === 'ar' || preg_match('/\.[a-z0-9]{2,5}$/i', $slug)) {
            return $path;
        }
        if (! isset($this->englishSlugs[$slug])) {
            return $path;
        }

        return Locale::path('/'.$slug.'/', 'ar').$m[2];
    }
}
