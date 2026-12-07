<?php

namespace App\Console\Commands;

use App\Cms\Locale;
use App\Cms\Translation\Memory;
use App\Cms\Translation\Segmenter;
use App\Models\Category;
use App\Models\Download;
use App\Models\FormOption;
use App\Models\Page;
use App\Models\Post;
use App\Models\PricingPlan;
use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Writes the English text that still needs an Arabic translation to database/content-ar/source/*.json
 * ({"English text": ""}), in chunks of about --size characters, grouped page by page.
 * Text already in the translation memory (database/content-ar/tm/*.json, lang/ar.json) is skipped.
 */
class CmsArExtract extends Command
{
    protected $signature = 'cms:ar-extract {--size=45000 : Characters of English per chunk}';

    protected $description = 'List the English website text that has no Arabic translation yet';

    public function handle(): int
    {
        $memory = Memory::load();
        $dir = base_path('database/content-ar/source');
        File::ensureDirectoryExists($dir);
        File::cleanDirectory($dir);

        $groups = [];
        $collect = function (string $group) use (&$groups, $memory) {
            return function (string $text) use (&$groups, $group, $memory) {
                if (! $memory->has($text)) {
                    $groups[$group][$text] = '';
                }

                return $text;
            };
        };

        foreach (Page::query()->where('status', 'published')->with(['sections', 'seo', 'faqs'])->orderBy('id')->get() as $page) {
            if (Locale::ofSlug($page->slug) !== 'en') {
                continue;
            }
            $tr = $collect('page:'.($page->slug ?: 'home'));
            Segmenter::plain($page->name, $tr);
            $this->seo($page->seo, $tr);
            foreach ($page->sections as $section) {
                Segmenter::html($section->content, $tr);
                Segmenter::attrs($section->attrs ?? [], $tr);
                foreach ($section->embeds ?? [] as $embed) {
                    Segmenter::attrs($embed['attrs'] ?? [], $tr);
                }
            }
            foreach ($page->faqs as $faq) {
                Segmenter::attrs($faq->question, $tr);
                Segmenter::attrs($faq->answer, $tr);
            }
        }

        foreach (Post::query()->whereIn('status', ['published', 'scheduled'])->with('seo')->orderBy('published_at')->get() as $post) {
            if (Locale::ofSlug($post->slug) !== 'en') {
                continue;
            }
            $tr = $collect('post:'.$post->slug);
            Segmenter::plain($post->title, $tr);
            Segmenter::attrs($post->excerpt, $tr);
            Segmenter::html($post->content, $tr);
            $this->seo($post->seo, $tr);
        }

        // Shared data shown by the code (forms, plans, downloads, settings): goes to lang/ar.json
        $data = $collect('data');
        foreach (FormOption::query()->get() as $o) {
            Segmenter::plain($o->value, $data);
            Segmenter::plain($o->label, $data);
            Segmenter::attrs($o->meta ?? [], $data);
        }
        foreach (PricingPlan::query()->get() as $p) {
            foreach (['name', 'audience', 'description', 'price_period', 'badge', 'cta_label'] as $f) {
                Segmenter::plain($p->{$f}, $data);
            }
            Segmenter::attrs($p->inclusions ?? [], $data);
        }
        foreach (Download::query()->get() as $d) {
            foreach (['name', 'description', 'platform'] as $f) {
                Segmenter::plain($d->{$f}, $data);
            }
        }
        foreach (Category::query()->get() as $c) {
            Segmenter::plain($c->name, $data);
        }
        foreach (Setting::query()->whereIn('key', ['address', 'hours', 'service_areas', 'stat_setup'])->get() as $s) {
            Segmenter::plain($s->value, $data);
        }

        $written = 0;
        $strings = 0;
        $chars = 0;
        if ($dataStrings = $groups['data'] ?? []) {
            $this->write("$dir/data.json", $dataStrings);
            $written++;
        }
        unset($groups['data']);

        $chunk = [];
        $size = 0;
        $n = 0;
        $flush = function () use (&$chunk, &$size, &$n, &$written, $dir) {
            if ($chunk) {
                // dated names, so a new round never reuses the name of a translation memory file already in tm/
                $this->write(sprintf('%s/content-%s-%02d.json', $dir, date('Ymd'), ++$n), $chunk);
                $written++;
                $chunk = [];
                $size = 0;
            }
        };
        $seen = [];
        foreach ($groups as $group => $texts) {
            foreach ($texts as $text => $_) {
                if (isset($seen[$text])) {
                    continue;
                }
                $seen[$text] = true;
                $chunk[$text] = '';
                $size += strlen($text);
                $strings++;
                $chars += strlen($text);
            }
            if ($size >= (int) $this->option('size')) {
                $flush();
            }
        }
        $flush();

        $this->info("Wrote $written file(s) to database/content-ar/source: $strings content strings ($chars chars) + ".count($dataStrings).' data strings.');

        return self::SUCCESS;
    }

    private function seo($seo, callable $tr): void
    {
        foreach (['title', 'description', 'focus_keyword', 'og_title', 'og_description'] as $f) {
            Segmenter::plain($seo?->{$f}, $tr);
        }
    }

    private function write(string $file, array $strings): void
    {
        File::put($file, json_encode($strings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
    }
}
