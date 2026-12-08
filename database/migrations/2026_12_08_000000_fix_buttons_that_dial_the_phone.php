<?php

use App\Mcp\Support\Activity;
use App\Models\Page;
use App\Models\PageSection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Buttons whose text promises something else (WhatsApp, Download, How to install, Talk To Expert ...) linked to
 * tel:, so they dialled the phone and showed up in analytics as phone leads. Each now goes where its text says:
 * WhatsApp, the download page, or the demo form (/contact/). Real call buttons ("Call Us", "Speak With Us",
 * "Talk to Our Sales Team", the number itself) keep tel:.
 *
 * The Arabic page gets the same links: its section (same key / sort order) has the same buttons in the same order.
 * Does nothing where the button was already changed. Revisions are kept (restore_section_revision undoes it).
 */
return new class extends Migration
{
    /** lower-case button text => new link */
    private const TARGETS = [
        'whatsapp' => '{{wa_link}}',
        'talk to expert' => '{{base}}/contact/',
        'speak with expert' => '{{base}}/contact/',
        'speak with an expert' => '{{base}}/contact/',
        'how to install' => '{{base}}/contact/',
        'get mobile pos' => '{{base}}/contact/',
        'multi company pos' => '{{base}}/contact/',
        'request integration' => '{{base}}/contact/',
        'download retailpro' => '{{base}}/downloads/',
        'download salonpro' => '{{base}}/salonpro/',
        'download restropro' => '{{base}}/restropro/',
        'download now' => '{{base}}/downloads/',
    ];

    /** [page slug, lower-case button text] => new link, where the page decides */
    private const PAGE_TARGETS = [
        'restaurant-management|download now' => '{{base}}/restropro/',
        'more-pos-industries|view more' => '{{base}}/furniture-store-pos-software/',
    ];

    private const ANCHOR = '#<a\b([^>]*)\bhref="tel:[^"]*"([^>]*)>(.*?)</a>#s';

    public function up(): void
    {
        if (! Schema::hasTable('page_sections')) {
            return;
        }

        $pages = Page::query()->pluck('slug', 'id');
        $ids = $pages->flip();
        $done = [];

        $sections = PageSection::query()->where('type', 'html')->where('content', 'like', '%href="tel:%')->get();
        foreach ($sections as $section) {
            $slug = (string) ($pages[$section->page_id] ?? '');
            if ($slug === 'ar' || str_starts_with($slug, 'ar/') || ! isset($pages[$section->page_id])) {
                continue;
            }
            [$html, $links] = $this->fix((string) $section->content, $slug);
            if (! array_filter($links)) {
                continue;
            }
            Activity::revision($section, 'Button linked to the phone by mistake');
            $section->content = $html;
            $section->save();
            $done[] = '/'.$slug.'/ #'.$section->id.': '.count(array_filter($links)).' button(s)';

            // the same section of the Arabic page
            $arabicId = $ids[$slug === '' ? 'ar' : 'ar/'.$slug] ?? null;
            $arabic = $arabicId ? PageSection::query()->where('page_id', $arabicId)->where('type', 'html')
                ->when($section->key, fn ($q) => $q->where('key', $section->key), fn ($q) => $q->where('sort_order', $section->sort_order))
                ->first() : null;
            if ($arabic && ($html = $this->apply((string) $arabic->content, $links)) !== null && $html !== $arabic->content) {
                Activity::revision($arabic, 'Button linked to the phone by mistake');
                $arabic->content = $html;
                $arabic->save();
                $done[] = '/ar/'.$slug.'/ #'.$arabic->id;
            }
        }

        if ($done) {
            \App\Cms\Cms::flush();
            Activity::log('update', null, null, ['fixed' => $done], 'Buttons that dialled the phone now go where their text says (migration)');
            Log::info('Phone button fixes: '.implode(' | ', $done));
        }
    }

    /**
     * English HTML: the tel: buttons whose text is not a call get their new link.
     *
     * @return array{0: string, 1: list<string|null>} the new HTML, and per tel: link in order its new link (null: unchanged)
     */
    public function fix(string $html, string $slug): array
    {
        $links = [];
        $html = preg_replace_callback(self::ANCHOR, function ($m) use ($slug, &$links) {
            $text = strtolower(trim(preg_replace('/\s+/', ' ', strip_tags($m[3]))));
            $to = self::PAGE_TARGETS[$slug.'|'.$text] ?? self::TARGETS[$text] ?? null;
            $links[] = $to;

            return $to === null ? $m[0] : $this->anchor($m, $to);
        }, $html);

        return [$html, $links];
    }

    /** Arabic HTML: the same new links (to the Arabic pages), by position. Null when its tel: links do not line up with the English ones. */
    public function apply(string $html, array $links): ?string
    {
        if (preg_match_all(self::ANCHOR, $html) !== count($links)) {
            return null;
        }
        $i = 0;

        return preg_replace_callback(self::ANCHOR, function ($m) use ($links, &$i) {
            $to = $links[$i++] ?? null;

            return $to === null ? $m[0] : $this->anchor($m, str_replace('{{base}}/', '{{base}}/ar/', $to));
        }, $html);
    }

    private function anchor(array $m, string $to): string
    {
        $attrs = $m[1].'href="'.$to.'"'.$m[2];
        if (str_starts_with($to, '{{wa_link}}') && ! str_contains($attrs, 'target=')) {
            $attrs .= ' target="_blank" rel="noopener"';
        }

        return '<a'.$attrs.'>'.$m[3].'</a>';
    }

    public function down(): void
    {
        // content: undo through list_section_revisions / restore_section_revision
    }
};
