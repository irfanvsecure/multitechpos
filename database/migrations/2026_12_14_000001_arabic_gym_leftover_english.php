<?php

use App\Mcp\Support\Activity;
use App\Models\Page;
use App\Models\PageSection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * /ar/gym-pos-software/ on the live site kept some English text: it was written on the English page
 * after the translations were made. Each English run of text (between tags; links and markup are
 * kept) becomes Arabic. Spaces and line breaks in the stored HTML may differ. Nothing happens where
 * the text is not there.
 */
return new class extends Migration
{
    /** Arabic page slug => [English text => Arabic text] */
    public const TEXTS = [
        'ar/gym-pos-software' => [
            'Complete Gym Management System for UAE Fitness Centers' => 'نظام متكامل لإدارة الصالات الرياضية لمراكز اللياقة في الإمارات',
            'Whether you run a boutique fitness studio or a large multi-branch gym, our POS system is built to scale with your growth. Read how' => 'سواء كنت تدير استوديو لياقة صغيرًا أو صالة رياضية كبيرة متعددة الفروع، فإن نظام نقاط البيع لدينا مصمم لينمو مع نمو أعمالك. اقرأ كيف',
            'gym membership management software stops revenue leaks' => 'يوقف برنامج إدارة عضويات الصالات الرياضية تسرّب الإيرادات',
            'from missed renewals and frozen accounts.' => 'الناتج عن التجديدات الفائتة والحسابات المجمّدة.',
            'FAQs About Gym POS Software in UAE' => 'الأسئلة الشائعة حول برنامج نقاط البيع للصالات الرياضية في الإمارات',
        ],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('page_sections')) {
            return;
        }
        $done = [];
        foreach (self::TEXTS as $slug => $texts) {
            $page = Page::query()->where('slug', $slug)->first();
            if (! $page) {
                continue;
            }
            foreach (PageSection::query()->where('page_id', $page->id)->where('type', 'html')->get() as $section) {
                $html = $this->translate((string) $section->content, $texts);
                if ($html !== $section->content) {
                    Activity::revision($section, 'English text left on the Arabic page');
                    $section->content = $html;
                    $section->save();
                    $done[] = '/'.$slug.'/ #'.$section->id;
                }
            }
        }
        if ($done) {
            \App\Cms\Cms::flush();
            Activity::log('update', null, null, ['translated' => $done], 'Arabic page: English text left over translated (migration)');
            Log::info('Arabic leftover English: '.implode(' | ', $done));
        }
    }

    /** Replaces each English text where it stands as text (not inside a tag), whatever the spacing. */
    public function translate(string $html, array $texts): string
    {
        foreach ($texts as $english => $arabic) {
            $words = preg_split('/\s+/', trim($english));
            $pattern = '/(?<=>|\s|^)'.implode('\s+', array_map(fn ($w) => preg_quote(htmlspecialchars($w, ENT_NOQUOTES), '/'), $words)).'(?=\s|<|$)/u';
            $html = preg_replace($pattern, $arabic, $html);
        }

        return $html;
    }

    public function down(): void
    {
        // content: undo through list_section_revisions / restore_section_revision
    }
};
